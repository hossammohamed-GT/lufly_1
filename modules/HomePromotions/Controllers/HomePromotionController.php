<?php declare(strict_types=1);

namespace Modules\HomePromotions\Controllers;

use App\Http\Controllers\Controller;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\UploadException;
use Core\Http\RedirectResponse;
use Core\Http\Request;
use Core\Http\Response;
use Core\Localization\Translator;
use InvalidArgumentException;
use Modules\HomePromotions\Services\HomePromotionService;
use Throwable;

class HomePromotionController extends Controller
{
    public function __construct(
        private readonly HomePromotionService $promotions,
        private readonly Translator $translator,
    ) {
    }

    public function index(): Response
    {
        return $this->view('homepromotions::Admin.index', [
            'title' => trans('home_promotions.admin_title'),
            'cards' => $this->promotions->adminCards(),
            'popup' => $this->promotions->adminPopup(),
            'flags' => $this->promotions->flags(),
            'products' => $this->promotions->productOptions(),
            'locales' => $this->translator->locales(),
            'localeNames' => $this->translator->supported(),
        ]);
    }

    public function createCard(): Response
    {
        return $this->cardForm(null);
    }

    public function editCard(int $id): Response
    {
        foreach ($this->promotions->adminCards() as $card) {
            if ((int) $card['id'] === $id) {
                return $this->cardForm($card);
            }
        }
        throw new NotFoundException('Promotional card not found.');
    }

    public function storeCard(Request $request): RedirectResponse
    {
        // Let ValidationException reach the framework handler so field errors
        // and old input are preserved instead of becoming a generic DB error.
        $data = $this->validatedCardData($request);
        try {
            $this->promotions->saveCard(null, $data, $request->file('image'), auth()->id());
        } catch (InvalidArgumentException|UploadException $exception) {
            return $this->cardError(null, $exception->getMessage());
        } catch (Throwable $exception) {
            logger('home_promotions.card_store_failed', ['error' => $exception->getMessage()]);
            return $this->cardError(null, 'The card could not be saved. Check the database patch and try again.');
        }

        return $this->redirect(route('admin.home-promotions.index'))->with('_success', trans('common.saved'));
    }

    public function updateCard(Request $request, int $id): RedirectResponse
    {
        $data = $this->validatedCardData($request);
        try {
            $this->promotions->saveCard($id, $data, $request->file('image'), auth()->id());
        } catch (InvalidArgumentException|UploadException $exception) {
            return $this->cardError($id, $exception->getMessage());
        } catch (Throwable $exception) {
            logger('home_promotions.card_update_failed', ['error' => $exception->getMessage(), 'id' => $id]);
            return $this->cardError($id, 'The card could not be saved. Check the database patch and try again.');
        }

        return $this->redirect(route('admin.home-promotions.index'))->with('_success', trans('common.saved'));
    }

    public function toggleCard(int $id): RedirectResponse
    {
        try {
            $this->promotions->toggleCard($id);
        } catch (Throwable $exception) {
            return $this->redirect(route('admin.home-promotions.index'))->withErrors([
                'form' => [$exception->getMessage()],
            ]);
        }
        return $this->redirect(route('admin.home-promotions.index'))->with('_success', trans('common.saved'));
    }

    public function deleteCard(int $id): RedirectResponse
    {
        try {
            $this->promotions->deleteCard($id);
        } catch (Throwable $exception) {
            return $this->redirect(route('admin.home-promotions.index'))->withErrors([
                'form' => [$exception->getMessage()],
            ]);
        }
        return $this->redirect(route('admin.home-promotions.index'))->with('_success', trans('common.deleted'));
    }

    public function popup(): Response
    {
        return $this->view('homepromotions::Admin.popup_form', [
            'title' => trans('home_promotions.popup_admin_title'),
            'popup' => $this->promotions->adminPopup(),
            'products' => $this->promotions->productOptions(),
            'locales' => $this->translator->locales(),
            'localeNames' => $this->translator->supported(),
        ]);
    }

    public function updatePopup(Request $request): RedirectResponse
    {
        $data = $this->validatedCardData($request);
        try {
            $this->promotions->savePopup($data, $request->file('image'), auth()->id());
        } catch (InvalidArgumentException|UploadException $exception) {
            return $this->redirect(route('admin.home-promotions.popup.edit'))
                ->withErrors(['form' => [$exception->getMessage()]])
                ->withInput();
        } catch (Throwable $exception) {
            logger('home_promotions.popup_save_failed', ['error' => $exception->getMessage()]);
            return $this->redirect(route('admin.home-promotions.popup.edit'))
                ->withErrors(['form' => ['The popup could not be saved. Check the database patch and try again.']])
                ->withInput();
        }

        return $this->redirect(route('admin.home-promotions.index'))->with('_success', trans('common.saved'));
    }

    public function toggleFlags(Request $request): RedirectResponse
    {
        $flag = (string) $request->input('flag', '');
        $map = [
            'home_enabled' => 'home_promotions.enabled',
            'section_visible' => 'home_promotions.section_visible',
            'popup_enabled' => 'home_popup.enabled',
        ];
        if (!isset($map[$flag])) {
            return $this->redirect(route('admin.home-promotions.index'))->withErrors([
                'form' => ['Unknown setting.'],
            ]);
        }

        try {
            $current = $this->promotions->flags();
            $this->promotions->setFlagValue($map[$flag], !(bool) ($current[$flag] ?? false), auth()->id());
        } catch (Throwable $exception) {
            return $this->redirect(route('admin.home-promotions.index'))->withErrors([
                'form' => [$exception->getMessage()],
            ]);
        }

        return $this->redirect(route('admin.home-promotions.index'))->with('_success', trans('common.saved'));
    }

    private function cardForm(?array $card): Response
    {
        return $this->view('homepromotions::Admin.card_form', [
            'title' => $card === null ? trans('home_promotions.add_card') : trans('home_promotions.edit_card'),
            'card' => $card,
            'products' => $this->promotions->productOptions(),
            'locales' => $this->translator->locales(),
            'localeNames' => $this->translator->supported(),
        ]);
    }

    private function cardError(?int $id, string $message): RedirectResponse
    {
        $route = $id === null
            ? route('admin.home-promotions.cards.create')
            : route('admin.home-promotions.cards.edit', ['id' => $id]);
        return $this->redirect($route)->withErrors(['form' => [$message]])->withInput();
    }

    private function validatedCardData(Request $request): array
    {
        $rules = [
            'target_type' => 'required|in:url,product',
            'link_url' => 'nullable|string|max:255',
            'product_id' => 'nullable|integer',
            'is_active' => 'nullable|in:0,1',
            'sort_order' => 'nullable|integer',
            'delay_seconds' => 'nullable|numeric',
            'duration_seconds' => 'nullable|numeric',
        ];
        foreach ($this->translator->locales() as $locale) {
            $required = $locale === 'en' ? 'required' : 'nullable';
            $rules['message_' . $locale] = $required . '|string|max:500';
            $rules['eyebrow_' . $locale] = 'nullable|string|max:150';
            $rules['description_' . $locale] = 'nullable|string|max:5000';
            $rules['cta_' . $locale] = 'nullable|string|max:150';
            $rules['alt_text_' . $locale] = 'nullable|string|max:255';
        }
        return $request->validate($rules);
    }
}
