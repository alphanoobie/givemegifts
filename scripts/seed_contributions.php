<?php
// Usage: php scripts/seed_contributions.php [count]
if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

require __DIR__ . '/../vendor/autoload.php';

$pdo = \App\Db::pdo();

$count = isset($argv[1]) ? max(1, (int) $argv[1]) : 1000;

$itemIds = $pdo->query('SELECT ItemID FROM WishlistItems')->fetchAll(PDO::FETCH_COLUMN);
if (!$itemIds) {
    exit("No items found. Load seed.sql first.\n");
}

// Weighted pick: 70% paid, 15% pending, 10% failed, 5% refunded
$statuses = array_merge(
    array_fill(0, 70, 'paid'),
    array_fill(0, 15, 'pending'),
    array_fill(0, 10, 'failed'),
    array_fill(0, 5, 'refunded')
);
$names    = ['Alex', 'Bree', 'Chen', 'Dana', 'Eli', 'Fatima', 'Greg', 'Hana',
             'Ivan', 'Jo', 'Kai', 'Lena', 'Mia', 'Noah', 'Omar', 'Priya'];
$messages = [null, null, 'Congratulations!', 'Best wishes', 'Cheers to you both', 'So happy for you'];
$runId    = bin2hex(random_bytes(3));   // keeps session IDs unique across runs

$stmt = $pdo->prepare(
    'INSERT INTO Contributions
       (ItemID, GuestName, GuestEmail, AmountCents, Message, Status, StripeSessionID, CreatedAt)
     VALUES
       (:item, :name, :email, :amount, :message, :status, :session, :created)'
);

$start = microtime(true);
$pdo->beginTransaction();
try {
    for ($i = 1; $i <= $count; $i++) {
        $name = $names[array_rand($names)];
        $stmt->execute([
            'item'    => $itemIds[array_rand($itemIds)],
            'name'    => $name,
            'email'   => strtolower($name) . random_int(1, 300) . '@example.com',
            'amount'  => random_int(2, 100) * 500,          // $10 to $500, in cents
            'message' => $messages[array_rand($messages)],
            'status'  => $statuses[array_rand($statuses)],
            'session' => "cs_test_fake_{$runId}_{$i}",
            'created' => date('Y-m-d H:i:s', time() - random_int(0, 90 * 86400)),
        ]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Failed, nothing inserted: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

printf("Inserted %d contributions in %.2f seconds.\n", $count, microtime(true) - $start);