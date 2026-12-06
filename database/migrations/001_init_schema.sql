-- TaxiTera initial schema
-- MySQL 8+ / MariaDB compatible; use utf8mb4 and InnoDB.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    user_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(13) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('commuter', 'admin') NOT NULL DEFAULT 'commuter',
    profile_image VARCHAR(500) NULL,
    language_pref ENUM('en', 'am') NOT NULL DEFAULT 'en',
    notifications_enabled BOOLEAN NOT NULL DEFAULT TRUE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_phone (phone),
    CONSTRAINT chk_users_phone CHECK (phone REGEXP '^\\+2519[0-9]{8}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stations (
    station_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    station_name VARCHAR(150) NOT NULL,
    station_name_am VARCHAR(150) NULL,
    description VARCHAR(500) NULL,
    description_am VARCHAR(500) NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    station_type VARCHAR(50) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (station_id),
    CONSTRAINT chk_stations_latitude CHECK (latitude BETWEEN -90 AND 90),
    CONSTRAINT chk_stations_longitude CHECK (longitude BETWEEN -180 AND 180)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_types (
    type_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    type_name VARCHAR(80) NOT NULL,
    type_name_am VARCHAR(80) NULL,
    description VARCHAR(500) NULL,
    description_am VARCHAR(500) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (type_id),
    UNIQUE KEY uq_transport_types_name (type_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS routes (
    route_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    type_id BIGINT UNSIGNED NOT NULL,
    start_station_id BIGINT UNSIGNED NOT NULL,
    end_station_id BIGINT UNSIGNED NOT NULL,
    route_name VARCHAR(150) NOT NULL,
    route_name_am VARCHAR(150) NULL,
    fare DECIMAL(10,2) NOT NULL,
    description VARCHAR(1000) NULL,
    description_am VARCHAR(1000) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (route_id),
    KEY idx_routes_type (type_id),
    KEY idx_routes_start (start_station_id),
    KEY idx_routes_end (end_station_id),
    CONSTRAINT chk_routes_fare CHECK (fare >= 0),
    CONSTRAINT fk_routes_type FOREIGN KEY (type_id) REFERENCES transport_types(type_id),
    CONSTRAINT fk_routes_start_station FOREIGN KEY (start_station_id) REFERENCES stations(station_id),
    CONSTRAINT fk_routes_end_station FOREIGN KEY (end_station_id) REFERENCES stations(station_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS route_stations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    route_id BIGINT UNSIGNED NOT NULL,
    station_id BIGINT UNSIGNED NOT NULL,
    stop_order SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_route_station (route_id, station_id),
    UNIQUE KEY uq_route_stop_order (route_id, stop_order),
    CONSTRAINT fk_route_stations_route FOREIGN KEY (route_id) REFERENCES routes(route_id) ON DELETE CASCADE,
    CONSTRAINT fk_route_stations_station FOREIGN KEY (station_id) REFERENCES stations(station_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS route_points (
    point_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    route_id BIGINT UNSIGNED NOT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    point_order SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (point_id),
    UNIQUE KEY uq_route_point_order (route_id, point_order),
    KEY idx_route_points_route (route_id),
    CONSTRAINT chk_route_points_latitude CHECK (latitude BETWEEN -90 AND 90),
    CONSTRAINT chk_route_points_longitude CHECK (longitude BETWEEN -180 AND 180),
    CONSTRAINT fk_route_points_route FOREIGN KEY (route_id) REFERENCES routes(route_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_routes (
    saved_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    route_id BIGINT UNSIGNED NOT NULL,
    saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (saved_id),
    UNIQUE KEY uq_saved_route (user_id, route_id),
    KEY idx_saved_routes_user (user_id),
    KEY idx_saved_routes_route (route_id),
    CONSTRAINT fk_saved_routes_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_saved_routes_route FOREIGN KEY (route_id) REFERENCES routes(route_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS help_guides (
    guide_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(180) NOT NULL,
    title_am VARCHAR(180) NULL,
    content TEXT NOT NULL,
    content_am TEXT NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (guide_id),
    UNIQUE KEY uq_help_guide_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    notification_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    title_am VARCHAR(180) NULL,
    message TEXT NOT NULL,
    message_am TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notification_id),
    KEY idx_notifications_user (user_id),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
