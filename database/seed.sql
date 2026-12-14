USE givemegifts;

-- Test login: sam@example.com / test1234
INSERT INTO
  Users (UserID, FirstName, LastName, Email, PasswordHash)
VALUES
  (
    1,
    'Sam',
    'Lee',
    'sam@example.com',
    '$2y$10$dqzZFbvEdkVtmfJUcS28JuM8Le/R8oR/RbCo5hn8vkH.wZ68aRbl6'
  );

INSERT INTO
  Weddings (
    WeddingID,
    OwnerID,
    PartnerID,
    Title,
    InviteToken,
    WeddingDate
  )
VALUES
  (
    1,
    1,
    NULL,
    'Sam & Alex',
    'a1b2c3d4e5f60718293a4b5c6d7e8f90',
    '2027-03-20'
  );

-- Item 3 has no contributions on purpose, so you can test the allowed delete
INSERT INTO
  WishlistItems (
    ItemID,
    WeddingID,
    Title,
    Description,
    GoalCents,
    SortOrder
  )
VALUES
  (
    1,
    1,
    'Honeymoon in Bali',
    'Flights and a week in Ubud',
    500000,
    1
  ),
  (
    2,
    1,
    'Espresso machine',
    'For our first home',
    120000,
    2
  ),
  (
    3,
    1,
    'Weekend away in the Barossa',
    'Cellar doors and a cosy cottage',
    80000,
    3
  ),
  (
    5,
    1,
    'Kitchen mixer',
    'For all the baking we plan to do',
    60000,
    5
  ),
  (
    6,
    1,
    'Camping gear',
    'A tent and two sleeping bags',
    30000,
    6
  );

;

-- Covers all four statuses. Session IDs are unique, as the column requires
INSERT INTO
  Contributions (
    ContributionID,
    ItemID,
    GuestName,
    GuestEmail,
    AmountCents,
    Message,
    Status,
    StripeSessionID
  )
VALUES
  (
    1,
    1,
    'Jo Nguyen',
    'jo@example.com',
    20000,
    'Have an amazing trip!',
    'paid',
    'cs_test_seed_001'
  ),
  (
    2,
    1,
    'Priya Shah',
    'priya@example.com',
    50000,
    'Love you both',
    'paid',
    'cs_test_seed_002'
  ),
  (
    3,
    1,
    'Tom Baker',
    'tom@example.com',
    10000,
    NULL,
    'pending',
    'cs_test_seed_003'
  ),
  (
    4,
    2,
    'Lena Fischer',
    'lena@example.com',
    15000,
    'For the morning coffees',
    'paid',
    'cs_test_seed_004'
  ),
  (
    5,
    2,
    'Marco Rossi',
    'marco@example.com',
    5000,
    NULL,
    'failed',
    'cs_test_seed_005'
  ),
  (
    6,
    2,
    'Aisha Khan',
    'aisha@example.com',
    12000,
    'Sorry, plans changed',
    'refunded',
    'cs_test_seed_006'
  ),
  (
    7,
    5,
    'Jo Nguyen',
    'jo@example.com',
    40000,
    'Bake us something!',
    'paid',
    'cs_test_seed_007'
  ),
  (
    8,
    5,
    'Lena Fischer',
    'lena@example.com',
    20000,
    NULL,
    'paid',
    'cs_test_seed_008'
  ),
  (
    9,
    5,
    'Tom Baker',
    'tom@example.com',
    5000,
    NULL,
    'pending',
    'cs_test_seed_009'
  ),
  (
    10,
    6,
    'Priya Shah',
    'priya@example.com',
    25000,
    'Have fun outdoors',
    'paid',
    'cs_test_seed_010'
  ),
  (
    11,
    6,
    'Marco Rossi',
    'marco@example.com',
    15000,
    'Cheers!',
    'paid',
    'cs_test_seed_011'
  );