-- TaxiTera MVP seed data for local development.
-- Re-running this migration is safe for its known seed records.

SET NAMES utf8mb4;

INSERT IGNORE INTO users (user_id, full_name, phone, password_hash, role, language_pref, notifications_enabled, is_active)
VALUES
    (1, 'TaxiTera Admin', '+251911000001', '$2b$10$YOiL18.oLRR841iyJcTRFeQFXF1puJFkkTIvAwXuOwwpkb1h67wmW', 'admin', 'en', TRUE, TRUE),
    (2, 'Demo Commuter', '+251911000002', '$2b$10$YOiL18.oLRR841iyJcTRFeQFXF1puJFkkTIvAwXuOwwpkb1h67wmW', 'commuter', 'en', TRUE, TRUE);

INSERT IGNORE INTO transport_types (type_id, type_name, type_name_am, description, description_am, is_active) VALUES
    (1, 'Minibus Taxi', 'ሚኒባስ ታክሲ', 'Shared city minibus taxi', 'የከተማ ሚኒባስ ታክሲ', TRUE),
    (2, 'Anbessa Bus', 'አንበሳ ባስ', 'Public Anbessa bus', 'የህዝብ አንበሳ ባስ', TRUE),
    (3, 'Sheger Bus', 'ሸገር ባስ', 'Public Sheger bus', 'የህዝብ ሸገር ባስ', TRUE),
    (4, 'Higer Midi-Bus', 'ሃይገር የመካከለኛ ባስ', 'Mid-size Higer city bus', 'መካከለኛ መጠን ያለው ሃይገር ባስ', TRUE);

INSERT IGNORE INTO stations (station_id, station_name, station_name_am, description, description_am, latitude, longitude, station_type, is_active) VALUES
    (1, 'Piazza', 'ፒያሳ', 'City center transport hub', 'የከተማ መሃል ትራንስፖርት ማዕከል', 9.0388000, 38.7523000, 'hub', TRUE),
    (2, 'Arat Kilo', '4ኛ ኪሎ', 'Arat Kilo station area', 'አራት ኪሎ ጣቢያ', 9.0309000, 38.7638000, 'hub', TRUE),
    (3, 'Mexico', 'ሜክሲኮ', 'Mexico Square station area', 'ሜክሲኮ አደባባይ ጣቢያ', 9.0127000, 38.7535000, 'hub', TRUE),
    (4, 'Megenagna', 'መገናኛ', 'Megenagna interchange', 'መገናኛ የመተላለፊያ ቦታ', 9.0105000, 38.7988000, 'hub', TRUE),
    (5, 'Bole', 'ቦሌ', 'Bole transport area', 'ቦሌ የመልቀቂያ አካባቢ', 8.9955000, 38.7854000, 'hub', TRUE),
    (6, 'CMC', 'ሲ.ኤም.ሲ', 'CMC station area', 'ሲ.ኤም.ሲ ጣቢያ', 9.0135000, 38.8111000, 'hub', TRUE),
    (7, 'Merkato', 'መርካቶ', 'Merkato market transport area', 'መርካቶ የገቢያ ቦታ', 9.0277000, 38.7371000, 'market', TRUE),
    (8, 'Torhailoch', 'ቶርሃይሎች', 'Torhailoch station area', 'ቶርሃይሎች ጣቢያ', 9.0467000, 38.7293000, 'hub', TRUE),
    (9, 'Gotera', 'ጎተራ', 'Gotera interchange', 'ጎተራ የመተላለፊያ ቦታ', 8.9996000, 38.7499000, 'hub', TRUE),
    (10, 'Ayat', 'አያት', 'Ayat residential transport area', 'አያት የመኖሪያ አካባቢ', 9.0157000, 38.8790000, 'residential', TRUE),
    (11, 'Kality', 'ካሊቲ', 'Kality interchange', 'ካሊቲ የመተላለፊያ ቦታ', 8.9162000, 38.7609000, 'hub', TRUE),
    (12, 'Lebu', 'ለቡ', 'Lebu station area', 'ለቡ ጣቢያ', 8.9530000, 38.7310000, 'residential', TRUE);

INSERT IGNORE INTO routes (route_id, type_id, start_station_id, end_station_id, route_name, route_name_am, fare, description, description_am, is_active) VALUES
    (1, 1, 1, 5, 'Piazza - Bole', 'ፒያሳ - ቦሌ', 17.50, 'City route via Arat Kilo and Mexico', 'በአራት ኪሎና ሜክሲኮ የሚያልፍ የከተማ መስመር', TRUE),
    (2, 2, 7, 4, 'Merkato - Megenagna', 'መርካቶ - መገናኛ', 18.00, 'Anbessa route through central Addis Ababa', 'በመሃል አዲስ አበባ የሚያልፍ አንበሳ መስመር', TRUE),
    (3, 3, 8, 11, 'Torhailoch - Kality', 'ቶርሃይሎች - ካሊቲ', 25.00, 'Long-distance Sheger bus route', 'ርቀት ያለው የሸገር ባስ መስመር', TRUE),
    (4, 4, 10, 2, 'Ayat - Arat Kilo', 'አያት - 4ኛ ኪሎ', 20.00, 'Midi-bus route via CMC and Megenagna', 'በሲ.ኤም.ሲና መገናኛ የሚያልፍ የመካከለኛ ባስ መስመር', TRUE),
    (5, 1, 12, 3, 'Lebu - Mexico', 'ለቡ - ሜክሲኮ', 15.00, 'Western Addis Ababa minibus route', 'የምዕራብ አዲስ አበባ ሚኒባስ መስመር', TRUE);

INSERT IGNORE INTO route_stations (route_id, station_id, stop_order) VALUES
    (1, 1, 1), (1, 2, 2), (1, 3, 3), (1, 5, 4),
    (2, 7, 1), (2, 1, 2), (2, 2, 3), (2, 4, 4),
    (3, 8, 1), (3, 7, 2), (3, 1, 3), (3, 9, 4), (3, 11, 5),
    (4, 10, 1), (4, 6, 2), (4, 4, 3), (4, 2, 4),
    (5, 12, 1), (5, 9, 2), (5, 3, 3);

INSERT IGNORE INTO route_points (route_id, latitude, longitude, point_order) VALUES
    (1, 9.0388000, 38.7523000, 1), (1, 9.0309000, 38.7638000, 2), (1, 9.0127000, 38.7535000, 3), (1, 8.9955000, 38.7854000, 4),
    (2, 9.0277000, 38.7371000, 1), (2, 9.0388000, 38.7523000, 2), (2, 9.0309000, 38.7638000, 3), (2, 9.0105000, 38.7988000, 4),
    (3, 9.0467000, 38.7293000, 1), (3, 9.0277000, 38.7371000, 2), (3, 9.0388000, 38.7523000, 3), (3, 8.9996000, 38.7499000, 4), (3, 8.9162000, 38.7609000, 5),
    (4, 9.0157000, 38.8790000, 1), (4, 9.0135000, 38.8111000, 2), (4, 9.0105000, 38.7988000, 3), (4, 9.0309000, 38.7638000, 4),
    (5, 8.9530000, 38.7310000, 1), (5, 8.9996000, 38.7499000, 2), (5, 9.0127000, 38.7535000, 3);

INSERT IGNORE INTO help_guides (guide_id, title, title_am, content, content_am, display_order, is_active) VALUES
    (1, 'Find a route', 'መስመር ፈልግ', 'Search for a destination, choose a station, and open the matching route details.', 'መድረሻ ፈልግ፣ ጣቢያ ምረጥ እና የሚመጣጠን መስመርን ክፈት።', 1, TRUE),
    (2, 'Save a route', 'መስመር አስቀምጥ', 'Use the bookmark button on route details to keep the route in Saved.', 'በመስመር ዝርዝር ገጽ ላይ ያለውን ምልክት በመጠቀም መስመሩን በተቀመጡ ውስጥ አስቀምጥ።', 2, TRUE),
    (3, 'Pay the listed fare', 'የተዘረዘረውን ዋጋ ክፈል', 'Shown fares are estimates. Confirm the final fare with the conductor or driver.', 'የታዩ ዋጋዎች ግምታዊ ናቸው። የመጨረሻ ዋጋውን ከነጂው ወይም ከሹፌሩ ጋር አረጋግጥ።', 3, TRUE);

INSERT IGNORE INTO notifications (notification_id, user_id, title, title_am, message, message_am) VALUES
    (1, NULL, 'Welcome to TaxiTera', 'እንኳን ወደ ታክሲተራ በደህና መጡ', 'TaxiTera route and fare information is available in English and Amharic.', 'የታክሲተራ መስመር እና ዋጋ መረጃ በእንግሊዝኛና በአማርኛ ይገኛል።');
