# Docker Development Environment for Codeigniter 3

This is development environment for Codeigniter 3 using docker containers

## Features

- php 7.4
- alpine linux
- mlocati/php-extension-installer
- redis and/or memcache
- nginx + php-fpm on single container

### Assumptions

- Databases would generally be used externally (except caching in this case)
- No built in SSL, requires proxy for ssl termination
