CREATE DATABASE IF NOT EXISTS givemegifts CHARACTER
SET
    utf8mb4;

USE givemegifts;

DROP TABLE IF EXISTS InviteLog;

DROP TABLE IF EXISTS Contributions;

DROP TABLE IF EXISTS WishlistItems;

DROP TABLE IF EXISTS Weddings;

DROP TABLE IF EXISTS Users;

CREATE TABLE
    givemegifts.Users (
        UserID INT NOT NULL AUTO_INCREMENT,
        FirstName VARCHAR(100) NOT NULL,
        LastName VARCHAR(100) NOT NULL,
        Email VARCHAR(100) NOT NULL,
        PasswordHash VARCHAR(255) NOT NULL,
        DateCreated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (UserID),
        UNIQUE (Email)
    );

CREATE TABLE
    givemegifts.Weddings (
        WeddingID INT NOT NULL AUTO_INCREMENT,
        -- Change OwnerID to Unique later. One user can only have one wedding
        OwnerID INT NOT NULL UNIQUE,
        PartnerID INT NULL,
        Title VARCHAR(150) NOT NULL,
        InviteToken CHAR(32) NOT NULL,
        WeddingDate DATE NOT NULL,
        CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (WeddingID),
        FOREIGN KEY (OwnerID) REFERENCES Users (UserID) ON DELETE RESTRICT,
        FOREIGN KEY (PartnerID) REFERENCES Users (UserID) ON DELETE SET NULL,
        UNIQUE (InviteToken)
    );

CREATE TABLE
    givemegifts.WishlistItems (
        ItemID INT NOT NULL AUTO_INCREMENT,
        WeddingID INT NOT NULL,
        Title VARCHAR(100) NOT NULL,
        Description TEXT NULL,
        GoalCents INT NOT NULL,
        ImagePath VARCHAR(255) NULL,
        SortOrder INT NULL,
        ArchivedAt DATETIME NULL,
        CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CHECK (GoalCents > 0),
        INDEX (WeddingID, SortOrder),
        PRIMARY KEY (ItemID),
        FOREIGN KEY (WeddingID) REFERENCES Weddings (WeddingID)
    );

CREATE TABLE
    givemegifts.Contributions (
        ContributionID INT NOT NULL AUTO_INCREMENT,
        ItemID INT NOT NULL,
        GuestName VARCHAR(100) NOT NULL,
        GuestEmail VARCHAR(100) NOT NULL,
        AmountCents INT NOT NULL,
        Message TEXT NULL,
        StripeSessionID VARCHAR(255) NULL UNIQUE,
        Status ENUM ('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
        ThankYouSentAt DATETIME NULL,
        CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (ContributionID),
        FOREIGN KEY (ItemID) REFERENCES WishlistItems (ItemID) ON DELETE RESTRICT
    );

CREATE TABLE InviteLog (
    InviteID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    WeddingID INT NOT NULL,
    Email VARCHAR(255) NOT NULL,
    SentAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX(WeddingID, SentAt),
    FOREIGN KEY(WeddingID) REFERENCES Weddings(WeddingID) ON DELETE CASCADE
)