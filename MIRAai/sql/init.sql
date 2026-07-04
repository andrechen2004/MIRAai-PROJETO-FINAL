CREATE DATABASE IF NOT EXISTS mirai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE mirai;

CREATE TABLE IF NOT EXISTS manual_sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_name VARCHAR(150) NOT NULL,
    subsection_name VARCHAR(150) DEFAULT NULL,
    content LONGTEXT NOT NULL,
    embedding LONGTEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO manual_sections (section_name, subsection_name, content)
VALUES
(
    'Station',
    'Basic Information',
    'During the creation of a new station, the platform allows the upload of an IGS station log file (.log) containing standardized descriptive information about the GNSS station, such as receiver and antenna specifications, antenna height, monumentation, and station identification data. When provided, this file is used to automatically populate several station fields, improving data consistency and reducing manual input. The Basic Information module presents the core descriptive data that characterizes the station, including the station name, geographical location, and spatial definition through both planar and geodetic coordinates.'
),
(
    'Station',
    'Equipment Information',
    'The module is used to define the hardware specifications of the GNSS station. This section includes the configuration of the receiver and antenna parameters required for proper data identification and processing. The receiver file extension is configured by the operator and can be selected according to the GNSS receiver manufacturer and data format. The available options are .sbf Septentrio uncompressed, .gz Septentrio compressed, .t02 Trimble, .m00 Leica, .cnb ComNav, .jps Javad.'
),
(
    'Station',
    'Communication Info',
    'The Communication Info module defines the parameters required to establish the connection between the GNSS station and the MIRAnet platform. This includes configuration of the connection type and port number used for station communication. Additionally, the module allows the definition of the GNSS observation interval for both hourly and daily data.'
),
(
    'Station',
    'Logging Information',
    'The Logging Information module allows the definition of the GNSS observation interval for both hourly and daily data, determining the frequency at which observations are recorded and transmitted. This configuration also controls whether hourly or daily data is available for the station. If No Data is selected, the corresponding hourly or daily options will not be available in the front and back office Overview interface.'
);