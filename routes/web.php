<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\CapsuleController;
use App\Http\Controllers\CapsuleInviteController;
use App\Http\Controllers\CapsuleManageController;
use App\Http\Controllers\CapsuleOpenController;
use App\Http\Controllers\ConfirmationResendController;
use App\Http\Controllers\LetterAttachmentController;
use App\Http\Controllers\LetterConfirmationController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterManageController;
use App\Http\Controllers\LetterOpenController;
use App\Http\Controllers\MyLettersController;
use App\Http\Controllers\NoticeController;
use App\Support\ConfirmationLinks;
use Illuminate\Support\Facades\Route;

Route::get('/', [LetterController::class, 'create'])->name('home');

Route::inertia('sobre', 'static/About')->name('about');
Route::inertia('privacidade', 'static/Privacy')->name('privacy');
Route::inertia('termos', 'static/Terms')->name('terms');
Route::get('aviso', [NoticeController::class, 'show'])->name('notice');

Route::post('confirmacao/{type}/{id}/reenviar', ConfirmationResendController::class)
    ->whereIn('type', array_keys(ConfirmationLinks::TYPES))
    ->middleware(['signed', 'throttle:6,1'])
    ->name('confirmations.resend');

Route::prefix('cartas')->name('letters.')->group(function () {
    Route::post('/', [LetterController::class, 'store'])->middleware('throttle:letters')->name('store');
    Route::get('enviada', [LetterController::class, 'sent'])->name('sent');
    Route::get('{letter}/confirmar', LetterConfirmationController::class)->whereUuid('letter')->middleware('throttle:30,1')->name('confirm');

    Route::get('gerenciar/{token}', [LetterManageController::class, 'show'])->name('manage');
    Route::post('gerenciar/{token}/cancelar', [LetterManageController::class, 'cancel'])
        ->middleware('throttle:20,1')
        ->name('cancel');
    Route::get('gerenciar/{token}/anexos/{attachment}', [LetterAttachmentController::class, 'showForToken'])
        ->name('attachments.show');
    Route::delete('gerenciar/{token}/anexos/{attachment}', [LetterAttachmentController::class, 'destroyForToken'])
        ->middleware('throttle:20,1')
        ->name('attachments.destroy');
});

// Abertura da carta entregue (link secreto enviado no e-mail de entrega).
Route::prefix('abrir/{token}')->name('letters.open')->middleware('throttle:60,1')->group(function () {
    Route::get('/', [LetterOpenController::class, 'show']);
    Route::post('/', [LetterOpenController::class, 'markOpened'])->name('.mark');
    Route::get('anexos/{attachment}', [LetterOpenController::class, 'attachment'])->name('.attachment');
    Route::post('metas/{goal}', [LetterOpenController::class, 'markGoal'])->name('.goal');
    Route::get('responder', [LetterOpenController::class, 'reply'])->name('.reply');
});

// Cápsulas em grupo
Route::prefix('capsulas')->name('capsules.')->group(function () {
    Route::get('nova', [CapsuleController::class, 'create'])->name('create');
    Route::post('/', [CapsuleController::class, 'store'])->middleware('throttle:letters')->name('store');
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('{capsule}/confirmar', [CapsuleController::class, 'confirm'])->whereUuid('capsule')->name('confirm');
        Route::get('mensagens/{contribution}/confirmar', [CapsuleInviteController::class, 'confirm'])->name('contributions.confirm');
    });

    Route::middleware('throttle:60,1')->group(function () {
        Route::get('gerenciar/{token}', [CapsuleManageController::class, 'show'])->name('manage');
        Route::delete('gerenciar/{token}/mensagens/{contribution}', [CapsuleManageController::class, 'remove'])->name('manage.remove');
        Route::post('gerenciar/{token}/cancelar', [CapsuleManageController::class, 'cancel'])->name('manage.cancel');
        Route::get('abrir/{token}', CapsuleOpenController::class)->name('open');
    });
});

// Link curto de convite, para compartilhar.
Route::get('c/{invite}', [CapsuleInviteController::class, 'show'])->middleware('throttle:60,1')->name('capsules.invite');
Route::post('c/{invite}', [CapsuleInviteController::class, 'store'])->middleware('throttle:letters')->name('capsules.contribute');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [MyLettersController::class, 'index'])->name('dashboard');

    Route::prefix('minhas-capsulas/{capsule}')->name('my-capsules.')->whereUuid('capsule')->group(function () {
        Route::get('/', [CapsuleManageController::class, 'showOwned'])->name('show');
        Route::delete('mensagens/{contribution}', [CapsuleManageController::class, 'removeOwned'])->name('remove');
        Route::post('cancelar', [CapsuleManageController::class, 'cancelOwned'])->name('cancel');
    });

    Route::prefix('minhas-cartas/{letter}')->name('my-letters.')->whereUuid('letter')->group(function () {
        Route::get('/', [MyLettersController::class, 'show'])->name('show');
        Route::get('editar', [MyLettersController::class, 'edit'])->name('edit');
        Route::put('/', [MyLettersController::class, 'update'])->name('update');
        Route::post('cancelar', [MyLettersController::class, 'cancel'])->name('cancel');
        Route::post('agendar', [MyLettersController::class, 'confirm'])->name('confirm');
        Route::get('anexos/{attachment}', [LetterAttachmentController::class, 'show'])
            ->scopeBindings()
            ->name('attachments.show');
    });
});

// Painel administrativo
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('cartas', [AdminController::class, 'letters'])->name('letters');
    Route::post('cartas/{letter}/reenviar', [AdminController::class, 'retryLetter'])->whereUuid('letter')->name('letters.retry');
    Route::get('capsulas', [AdminController::class, 'capsules'])->name('capsules');
    Route::post('capsulas/{capsule}/reabrir', [AdminController::class, 'retryCapsule'])->whereUuid('capsule')->name('capsules.retry');
    Route::get('usuarios', [AdminController::class, 'users'])->name('users');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
