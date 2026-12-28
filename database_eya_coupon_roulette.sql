-- Migration: store the roulette result on each coupon so it cannot be rerolled.
-- Run once after database_eya.sql or database_eya_coupons.sql on villeconnect.
USE villeconnect;

ALTER TABLE Coupon
    ADD COLUMN gain_dt TINYINT UNSIGNED NULL DEFAULT NULL AFTER reduction;
