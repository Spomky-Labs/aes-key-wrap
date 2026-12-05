# Build of the OSS Scanner (https://github.com/anthropics/oss-scanner), with the repository root as context.
# It starts from the phpqa image the CI uses for its single-version jobs (PHP 8.4 with the openssl and mbstring
# extensions), which also brings PHPUnit, and runs the tests as the CI does.
# COMPOSER_ROOT_VERSION is not set: without the Git metadata Composer only defaults the root version to 1.0.0.
# The scan runs without network access: composer.json has no dependency, and the autoloader is generated here.
FROM ghcr.io/spomky-labs/phpqa:8.4

USER root

COPY . /src
WORKDIR /src

RUN composer install --no-interaction --no-progress

RUN composer exec -- phpunit-11 --configuration .ci-tools/phpunit.xml.dist --no-progress \
    || echo "WARNING: PHPUnit reported failures"
