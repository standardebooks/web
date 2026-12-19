CREATE TABLE IF NOT EXISTS `ApiKeys` (
  `UserId` int(10) unsigned NOT NULL,
  `ApiKey` uuid NOT NULL DEFAULT uuid_v4(),
  `IsEnabled` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `Notes` varchar(255) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ApiKey`),
  KEY `UserId` (`UserId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
