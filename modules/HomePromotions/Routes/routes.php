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

        // Multiple independent image rows for the delayed popup.
        $router->get('/popup', [HomePromotionController::class, 'popup'])->name('popup.edit');
        $router->get('/popup/create', [HomePromotionController::class, 'createPopup'])->name('popup.create');
        $router->post('/popup/create', [HomePromotionController::class, 'storePopup'])->name('popup.store');
        $router->get('/popup/{id}/edit', [HomePromotionController::class, 'editPopup'])->where('id', '\\d+')->name('popup.item_edit');
        $router->post('/popup', [HomePromotionController::class, 'updatePopup'])->name('popup.update');
        $router->post('/popup/{id}/update', [HomePromotionController::class, 'updatePopup'])->where('id', '\\d+')->name('popup.update_item');
        $router->post('/popup/{id}/toggle', [HomePromotionController::class, 'togglePopup'])->where('id', '\\d+')->name('popup.toggle');
        $router->post('/popup/{id}/delete', [HomePromotionController::class, 'deletePopup'])->where('id', '\\d+')->name('popup.delete');

        $router->get('/cards/create', [HomePromotionController::class, 'createCard'])->name('cards.create');
        $router->post('/cards', [HomePromotionController::class, 'storeCard'])->name('cards.store');
        $router->get('/{id}/edit', [HomePromotionController::class, 'editCard'])->where('id', '\\d+')->name('cards.edit');
        $router->post('/{id}', [HomePromotionController::class, 'updateCard'])->where('id', '\\d+')->name('cards.update');
        $router->post('/{id}/toggle', [HomePromotionController::class, 'toggleCard'])->where('id', '\\d+')->name('cards.toggle');
        $router->post('/{id}/delete', [HomePromotionController::class, 'deleteCard'])->where('id', '\\d+')->name('cards.delete');
    });
};
