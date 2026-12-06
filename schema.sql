CREATE SCHEMA givemegifts
CREATE TABLE
    givemegifts.Users (
        UserID INT NOT NULL AUTO_INCREMENT,
        FirstName VARCHAR(100) NOT NULL,
        LastName VARCHAR(100) NOT NULL,
        Email VARCHAR(100) NOT NULL,
        PasswordHash VARCHAR(255) NOT NULL,
        DateCreated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (UserID),
        UNIQUE (Email)
    );

CREATE TABLE
    givemegifts.Weddings (
        WeddingID INT NOT NULL AUTO_INCREMENT,
        OwnerID INT NOT NULL UNIQUE,
        InviteToken CHAR(32) NOT NULL,
        WeddingDate DATETIME NOT NULL,
        PRIMARY KEY (WeddingID),
        FOREIGN KEY (OwnerID) REFERENCES Users (UserID),
        UNIQUE (InviteToken)
    )
CREATE TABLE
    givemegifts.WishlistItems (
        ItemID INT NOT NULL AUTO_INCREMENT,
        WeddingID INT NOT NULL,
        Title VARCHAR(100),
        NOT NULL,
        Description TEXT NULL,
        GoalCents INT NOT NULL,
        SORT_ORDER INT NULL,
        PRIMARY KEY (ItemID),
        FOREIGN KEY (WeddingID) REFERENCES Weddings (WeddingID)
    )
CREATE TABLE
    givemegifts.Contributions (
        ContributionID INT NOT NULL AUTO_INCREMENT,
        ItemID INT NOT NULL,
        GuestEmail VARCHAR(100) NOT NULL,
        Message TEXT NULL,
        StripeSessionID VARCHAR(255) NULL UNIQUE,
        PRIMARY KEY (ContributionID),
        FOREIGN KEY (ItemID) REFERENCES WishlistItems (ItemID)
    )