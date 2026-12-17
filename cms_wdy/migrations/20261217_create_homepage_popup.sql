-- Corrective migration for databases where migrations.sql was previously
-- recorded without creating the homepage popup feature table.
CREATE TABLE IF NOT EXISTS `homepage_popup` (
  `id` int(10) unsigned NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT '0',
  `title` varchar(255) DEFAULT NULL,
  `content` mediumtext,
  `button_text` varchar(255) DEFAULT NULL,
  `button_url` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `homepage_popup` (`id`, `enabled`, `title`, `content`, `button_text`, `button_url`, `updated_at`)
SELECT 1, 0, '', '', '', '', NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `homepage_popup` WHERE `id` = 1
);
