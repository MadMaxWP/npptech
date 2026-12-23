#!/bin/bash
# starts the site. the commit is only for the link in the menu, so go on without it
timeout 10 php bin/commit.php || true
exec heroku-php-apache2 public/
