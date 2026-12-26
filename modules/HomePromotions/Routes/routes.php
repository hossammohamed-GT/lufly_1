<?php declare(strict_types=1);

use Core\Http\Router;
use Modules\HomePromotions\Controllers\HomePromotionController;

return function (Router $router): void {
    $router->group([
        'prefix' => 'admin/home-promotions',
        'middleware' => ['web', 'auth', 'permission:announcements.manage'],
        'name' => 'admin.home-promotions.',
    ], function (Router $router): void {
        $router->get('/', [HomePromotionController::class, 'index'])->name('index');
        $router->post('/toggles', [HomePromotionController::class, 'toggleFlags'])->name('toggles');

        $router->get('/cards/create', [HomePromotionController::class, 'createCard'])->name('cards.create');
        $router->post('/cards', [HomePromotionController::class, 'storeCard'])->name('cards.store');
        $router->get('/{id}/edit', [HomePromotionController::class, 'editCard'])->where('id', '\\d+')->name('cards.edit');
        $router->post('/{id}', [HomePromotionController::class, 'updateCard'])->where('id', '\\d+')->name('cards.update');
        $router->post('/{id}/toggle', [HomePromotionController::class, 'toggleCard'])->where('id', '\\d+')->name('cards.toggle');
        $router->post('/{id}/delete', [HomePromotionController::class, 'deleteCard'])->where('id', '\\d+')->name('cards.delete');

        $router->get('/popup', [HomePromotionController::class, 'popup'])->name('popup.edit');
        $router->post('/popup', [HomePromotionController::class, 'updatePopup'])->name('popup.update');
    });
};
