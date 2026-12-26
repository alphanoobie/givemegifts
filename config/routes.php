<?php
use App\Controller\AuthController;
use App\Controller\GuestController;
use App\Controller\HomeController;
use App\Controller\ItemController;
use App\Controller\WebhookController;
use App\Controller\WishlistController;

// Route format:
//   'METHOD /path' => [[ControllerClass::class, 'method'], [flags]]
//
// Supported flags:
//   auth    (bool, default false) : require a logged-in session
//   csrf    (bool, default false) : verify CSRF token before invoking the handler
//   upload  (bool, default false) : allow handler to report post_max_size errors before CSRF check
//   session (bool, default true)  : start the PHP session for this route
//   private (bool, default false) : send no-referrer and noindex headers for secret-token URLs

return [
    'GET /'                         => [[HomeController::class, 'index'], []],
    'GET /index.php'                => [[HomeController::class, 'index'], []],
    'GET /about.php'                => [[HomeController::class, 'about'], []],

    'GET /login.php'                => [[AuthController::class, 'showLogin'], []],
    'POST /handle_login.php'        => [[AuthController::class, 'login'], ['csrf' => true]],
    'POST /handle_logout.php'       => [[AuthController::class, 'logout'], ['csrf' => true]],
    'GET /signup.php'               => [[AuthController::class, 'showSignup'], []],
    'POST /handle_signup.php'       => [[AuthController::class, 'signup'], ['csrf' => true]],

    'GET /create-wishlist.php'      => [[WishlistController::class, 'showCreate'], ['auth' => true]],
    'POST /create.php'              => [[WishlistController::class, 'create'], ['auth' => true, 'csrf' => true]],
    'GET /wishlist.php'             => [[WishlistController::class, 'show'], ['auth' => true]],
    'POST /send_invites.php'        => [[WishlistController::class, 'sendInvites'], ['auth' => true, 'csrf' => true]],

    'POST /add_item.php'            => [[ItemController::class, 'add'], ['auth' => true, 'csrf' => true, 'upload' => true]],
    'GET /edit_item.php'            => [[ItemController::class, 'showEdit'], ['auth' => true]],
    'POST /edit_item.php'           => [[ItemController::class, 'update'], ['auth' => true, 'csrf' => true, 'upload' => true]],
    'POST /delete_item.php'         => [[ItemController::class, 'delete'], ['auth' => true, 'csrf' => true]],
    'POST /archive_item.php'        => [[ItemController::class, 'archive'], ['auth' => true, 'csrf' => true]],

    'GET /guest.php'                => [[GuestController::class, 'show'], ['private' => true]],
    'POST /contribute.php'          => [[GuestController::class, 'contribute'], ['csrf' => true]],
    'GET /contribution_success.php' => [[GuestController::class, 'success'], ['private' => true]],

    'POST /webhook.php'             => [[WebhookController::class, 'handle'], ['session' => false, 'csrf' => false]],
];
