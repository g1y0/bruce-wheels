
-- For local dev, uncomment the 3 lines below if needed:
-- DROP DATABASE IF EXISTS bruce_wheels;
-- CREATE DATABASE bruce_wheels CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE if0_43679414_bruce_wheels;



-- users - stores all cx,staff,admin accoutns.
-- role-based features: 
-- cx - reserve,wishlist,sales
-- staff - create/manage vehicles,reservations,sales
-- admin - full system access

CREATE TABLE users (
  user_id        INT AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  phone          VARCHAR(20) NULL,
  role           ENUM('customer', 'staff', 'admin') NOT NULL DEFAULT 'customer',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  -- Helps when filtering users by their account role.
  INDEX idx_users_role (role)
);



-- makes - stores manufacturers like bmw, porsche

CREATE TABLE makes (
  make_id  INT AUTO_INCREMENT PRIMARY KEY,
  name     VARCHAR(60) NOT NULL UNIQUE
);


-- models - stores model offered by that manufacturer, one model one make.

CREATE TABLE models (
  model_id   INT AUTO_INCREMENT PRIMARY KEY,
  make_id    INT NOT NULL,
  name       VARCHAR(60) NOT NULL,
  body_type  VARCHAR(20) NOT NULL,

  -- a model name only needs to be unique within its manufacturer.
  -- different makes can have models with the same name.
  UNIQUE KEY uq_models_make_name (make_id, name),

  CONSTRAINT fk_models_make
    FOREIGN KEY (make_id) REFERENCES makes(make_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
    -- updates the make_id if the referenced id changes.
    -- prevents deleting a make that still has models.
);

-- variants - store different variants/verions of each model. one variant, one model.

CREATE TABLE variants (
  variant_id    INT AUTO_INCREMENT PRIMARY KEY,
  model_id      INT NOT NULL,
  name          VARCHAR(80) NOT NULL,
  engine        VARCHAR(50) NULL,
  transmission  VARCHAR(20) NOT NULL,
  fuel_type     VARCHAR(20) NOT NULL,
  seats         TINYINT NOT NULL,
  base_price    DECIMAL(12,2) NOT NULL,

  -- same with make model unique id.
  UNIQUE KEY uq_variants_model_name (model_id, name),

  CONSTRAINT fk_variants_model
    FOREIGN KEY (model_id) REFERENCES models(model_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
    -- same logic with make model
);



-- vehicles - stores the all available cars.
-- each vehicle is linked to a variant.
-- a variant can have multiple vehicles.
-- each vehicle can have its own vin, color, mileage, vehicle_condition, and selling price.
CREATE TABLE vehicles (
  vehicle_id         INT AUTO_INCREMENT PRIMARY KEY,
  variant_id         INT NOT NULL,
  vin                CHAR(17) NOT NULL UNIQUE,
  year               SMALLINT NOT NULL,
  color              VARCHAR(30) NOT NULL,
  mileage_km         INT NOT NULL DEFAULT 0,
  vehicle_condition  ENUM('new', 'used') NOT NULL,
  price              DECIMAL(12,2) NOT NULL,
  description        TEXT NULL,
  status             ENUM('available', 'reserved', 'sold') NOT NULL DEFAULT 'available',

  -- soft delete
  is_deleted         BOOLEAN NOT NULL DEFAULT FALSE,

  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  -- helps filter inventory by deletion status and availability.
  INDEX idx_vehicles_active_status (is_deleted, status),

  -- helps with searches and sorting involving year and price.
  INDEX idx_vehicles_year_price (year, price),

  -- helps retrieve recently added vehicles.
  INDEX idx_vehicles_created (created_at),

  CONSTRAINT fk_vehicles_variant
    FOREIGN KEY (variant_id) REFERENCES variants(variant_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
  -- same logic as make model and model variant
);


-- vehicle photos - stores the image paths for each vehicle. one vehicle can have multiple photos.

CREATE TABLE vehicle_photos (
  photo_id    INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id  INT NOT NULL,
  file_path   VARCHAR(255) NOT NULL,

  -- for the display catalog
  is_primary  BOOLEAN NOT NULL DEFAULT FALSE,

  -- display order for the carousell
  sort_order  TINYINT NOT NULL DEFAULT 0,

  -- helps retrieve a vehicle's photos in the correct display order.
  INDEX idx_photos_vehicle_sort (vehicle_id, is_primary, sort_order),

  CONSTRAINT fk_photos_vehicle
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
    ON UPDATE CASCADE ON DELETE CASCADE
    -- cascade delete photos if vehicle delete
);


-- reservations - stores cx reqs to reserve vehicles
-- staff can be assigned to handle reservations

CREATE TABLE reservations (
  reservation_id  INT AUTO_INCREMENT PRIMARY KEY,
  user_id         INT NOT NULL,
  vehicle_id      INT NOT NULL,
  status          ENUM('pending', 'confirmed', 'cancelled', 'sold') NOT NULL DEFAULT 'pending',
  handled_by      INT NULL,
  reserved_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  -- helps retrieve a customer's reservations by their status.
  INDEX idx_reservations_user_status (user_id, status),

  -- helps check reservation records associated with a vehicle.
  INDEX idx_reservations_vehicle_status (vehicle_id, status),

  CONSTRAINT fk_reservations_customer
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
    -- dont delete a cx acc with a resercation 

  CONSTRAINT fk_reservations_vehicle
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
    -- dont delete a vehicle with a resercation

  CONSTRAINT fk_reservations_handler
    FOREIGN KEY (handled_by) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE SET NULL
    -- keeps the reservation if its assigned staff account is deleted, but clears the reference to that staff member.
);


-- wishlist -stores saved vehicles by cx. one cx can have many wishlists.

CREATE TABLE wishlists (
  user_id     INT NOT NULL,
  vehicle_id  INT NOT NULL,
  added_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  -- composite pk prevents a customer from adding the same vehicle to their wishlist more than once.
  PRIMARY KEY (user_id, vehicle_id),

  CONSTRAINT fk_wishlists_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
    -- removes wishlist entries when a user is deleted.

  CONSTRAINT fk_wishlists_vehicle
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
    ON UPDATE CASCADE ON DELETE CASCADE
    -- removes wishlist entries when a vehicle is permanently deleted.
);



-- sales - stores all sales and the people involved
CREATE TABLE sales (
  sale_id         INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id      INT NOT NULL UNIQUE,
  customer_id     INT NOT NULL,
  sold_by         INT NOT NULL,
  reservation_id  INT NULL UNIQUE,
  sale_price      DECIMAL(12,2) NOT NULL,
  sold_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  -- helps retrieve sales by date or customer.
  INDEX idx_sales_sold_at (sold_at),
  INDEX idx_sales_customer (customer_id),

  -- each vehicle can only have one sale record.
  CONSTRAINT fk_sales_vehicle
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,

  -- keeps the customer record associated with the sale.
  CONSTRAINT fk_sales_customer
    FOREIGN KEY (customer_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,

  -- keeps the staff member associated with the sale.
  CONSTRAINT fk_sales_staff
    FOREIGN KEY (sold_by) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,

  -- a reservation can only be linked to one sale.
  -- null is allowed for sales that did not originate from a reservation.
  CONSTRAINT fk_sales_reservation
    FOREIGN KEY (reservation_id) REFERENCES reservations(reservation_id)
    ON UPDATE CASCADE ON DELETE SET NULL
);
