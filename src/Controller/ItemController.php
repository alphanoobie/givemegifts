<?php
namespace App\Controller;

use App\Auth;
use App\Db;
use App\Item;
use App\Upload;
use PDOException;

final class ItemController
{
    public function add(): void
    {
        if (Upload::postTooLarge()) {
            $_SESSION['item_flash'] = [
                'errors' => ['That upload is too large. Images can be up to 3 MB.'],
                'old'    => [],
            ];
            redirect('/wishlist.php');
        }

        $result = Item::validate($_POST);
        $image  = Upload::validate($_FILES['image'] ?? null);

        $errors = $result['errors'];
        if ($image['error'] !== null) {
            $errors[] = $image['error'];
        }

        if ($errors) {
            $_SESSION['item_flash'] = ['errors' => $errors, 'old' => $result['old']];
            redirect('/wishlist.php');
        }

        $stored = null;
        if ($image['upload'] !== null) {
            $stored = Upload::save($image['upload']);
            if ($stored === null) {
                $_SESSION['item_flash'] = [
                    'errors' => ['The image could not be processed. Try a different file.'],
                    'old'    => $result['old'],
                ];
                redirect('/wishlist.php');
            }
        }

        try {
            $added = (new Item(Db::pdo()))->addForUser(
                Auth::id(),
                $result['item']['name'],
                $result['item']['description'] === '' ? null : $result['item']['description'],
                $result['item']['goal_cents'],
                $stored
            );
        } catch (PDOException $e) {
            Upload::delete($stored);
            error_log($e->getMessage());
            abort(500);
        }

        if (!$added) {
            Upload::delete($stored);
            redirect('/create-wishlist.php');
        }

        $_SESSION['flash_message'] = 'Item added.';
        redirect('/wishlist.php');
    }

    public function showEdit(): void
    {
        [$itemId, $item] = $this->findOwnedItem();

        render('edit_item', [
            'pageTitle' => 'Edit ' . $item['Title'],
            'itemId'    => $itemId,
            'item'      => $item,
            'errors'    => [],
            'form'      => [
                'item_name'        => $item['Title'],
                'item_description' => $item['Description'] ?? '',
                'goal_amount'      => centsToInput((int) $item['GoalCents']),
            ],
        ]);
    }

    public function update(): void
    {
        [$itemId, $item] = $this->findOwnedItem();

        $errors = [];
        $form   = [
            'item_name'        => $item['Title'],
            'item_description' => $item['Description'] ?? '',
            'goal_amount'      => centsToInput((int) $item['GoalCents']),
        ];

        if (Upload::postTooLarge()) {
            $errors = ['That upload is too large. Images can be up to 3 MB.'];
        } else {
            $result = Item::validate($_POST);
            $image  = Upload::validate($_FILES['image'] ?? null);

            $errors = $result['errors'];
            if ($image['error'] !== null) {
                $errors[] = $image['error'];
            }
            $form = $result['old'];

            $newName = null;
            $remove  = ($_POST['remove_image'] ?? '') === '1';

            if (!$errors && $image['upload'] !== null) {
                $newName = Upload::save($image['upload']);
                if ($newName === null) {
                    $errors[] = 'The image could not be processed. Try a different file.';
                }
            }

            if (!$errors) {
                $replace = $newName !== null || $remove;
                try {
                    (new Item(Db::pdo()))->update(
                        Auth::id(),
                        $itemId,
                        $result['item']['name'],
                        $result['item']['description'] === '' ? null : $result['item']['description'],
                        $result['item']['goal_cents'],
                        $newName,
                        $replace
                    );
                } catch (PDOException $e) {
                    Upload::delete($newName);
                    error_log($e->getMessage());
                    abort(500);
                }

                if ($replace) {
                    Upload::delete($item['ImagePath'] ?? null);
                }

                $_SESSION['flash_message'] = 'Item updated.';
                redirect('/wishlist.php');
            }
        }

        render('edit_item', [
            'pageTitle' => 'Edit ' . $item['Title'],
            'itemId'    => $itemId,
            'item'      => $item,
            'errors'    => $errors,
            'form'      => $form,
        ]);
    }

    public function delete(): void
    {
        $itemId = filter_var($_POST['item'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($itemId === false) {
            abort(400);
        }

        try {
            $repo    = new Item(Db::pdo());
            $userId  = Auth::id();
            $item    = $repo->forUser($userId, $itemId);
            $deleted = $repo->delete($userId, $itemId);

            if ($deleted && $item !== null) {
                Upload::delete($item['ImagePath'] ?? null);
            }
            $_SESSION['flash_message'] = $deleted ? 'Item deleted.' : 'Item not found.';
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                $_SESSION['flash_message'] =
                    'This item has contributions, so it cannot be deleted. Archive it instead.';
            } else {
                error_log($e->getMessage());
                abort(500);
            }
        }

        redirect('/wishlist.php');
    }

    public function archive(): void
    {
        $itemId = filter_var($_POST['item'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($itemId === false) {
            abort(400);
        }

        try {
            $archived = (new Item(Db::pdo()))->archive(Auth::id(), $itemId);
            $_SESSION['flash_message'] = $archived
                ? 'Item archived.'
                : 'Item not found or already archived.';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        redirect('/wishlist.php');
    }

    private function findOwnedItem(): array
    {
        $itemId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($itemId === false) {
            $this->notFound();
        }

        try {
            $item = (new Item(Db::pdo()))->forUser(Auth::id(), $itemId);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        if ($item === null) {
            $this->notFound();
        }

        return [$itemId, $item];
    }

    private function notFound(): never
    {
        render('errors/404', [
            'pageTitle' => 'Item not found',
            'heading'   => 'Item not found',
            'message'   => 'This item does not exist or you do not have access to it.',
        ], 404);
        exit;
    }
}
