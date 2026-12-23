# NPP Tech

Charts about new page patrol on English Wikipedia: backlog, reviews and reviewers.

https://npptech.toolforge.org/

## Files

* `public/` - pages, css and js
* `src/charts.php` - list of charts
* `src/stats.php` - where each number comes from
* `src/latest.php` - last value of each chart and how much it changed in a week
* `bin/update.php` - hourly and daily jobs that save the numbers to ToolsDB
* `bin/backup.php` - monthly backup to `~/backups`

## Data

    /npp/data.php?type=unreviewedArticles&period=30

`type` is a name from `src/charts.php`, `period` is in days. Add `&format=csv` for CSV, and `&by=month` for monthly totals of the daily charts.

## Deploy

Merging to `main` deploys it to Toolforge. GitLab CI needs the `TOOLS_DEPLOY_TOKEN` variable for this (masked and protected). To get a token, run this in the tool account:

    toolforge components deploy-token create

## Run it locally

You need PHP 8.3 or newer and MariaDB.

    CREATE DATABASE npptech;
    CREATE USER 'npp'@'localhost' IDENTIFIED BY 'npp';
    GRANT ALL PRIVILEGES ON npptech.* TO 'npp'@'localhost';

Make the table with `sql/schema.sql`, then:

    export DB_HOST=localhost DB_NAME=npptech DB_USER=npp DB_PASSWORD=npp
    php bin/update.php hourly
    php -S localhost:3000 -t public

The daily job needs the wiki replicas, so it only works on Toolforge.
