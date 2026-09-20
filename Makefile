DOCDIR := doc/api/
DOCKER_IMAGE ?= carddavclient-dev
DOCKER_PHP_VERSION ?= 8.3
DOCKER_RUN = docker run --rm --network host --user "$(shell id -u):$(shell id -g)" -e COMPOSER_HOME=/tmp/composer -e XDG_CACHE_HOME=/tmp/cache -e XDEBUG_MODE=coverage -v "$(CURDIR):/app" -w /app $(DOCKER_IMAGE)

# Set some options on Github actions
ifeq ($(CI),true)
PSALM_XOPTIONS=--shepherd --no-progress --no-cache
endif

.PHONY: all stylecheck formatcheck format phpcompatcheck staticanalyses psalmanalysis doc tests verification docker-build docker-install docker-unit docker-psalm docker-format-check docker-format docker-verify

all: staticanalyses doc

verification: staticanalyses tests

staticanalyses: stylecheck phpcompatcheck psalmanalysis

formatcheck:
	vendor-bin/php-cs-fixer/vendor/bin/php-cs-fixer fix --dry-run --diff --using-cache=no

format:
	vendor-bin/php-cs-fixer/vendor/bin/php-cs-fixer fix

docker-build:
	docker build --build-arg PHP_VERSION=$(DOCKER_PHP_VERSION) -t $(DOCKER_IMAGE) .

docker-install: docker-build
	$(DOCKER_RUN) composer update --no-interaction --no-progress
	$(DOCKER_RUN) composer bin psalm update --no-interaction --no-progress
	$(DOCKER_RUN) composer bin php-cs-fixer update --no-interaction --no-progress

docker-unit:
	$(DOCKER_RUN) make unittests

docker-psalm:
	$(DOCKER_RUN) make psalmanalysis

docker-format-check:
	$(DOCKER_RUN) make formatcheck

docker-format:
	$(DOCKER_RUN) make format

docker-verify: docker-install
	$(DOCKER_RUN) make stylecheck phpcompatcheck psalmanalysis formatcheck unittests

stylecheck:
	vendor/bin/phpcs --colors --standard=PSR12 src/ tests/

phpcompatcheck:
	@for phpvers in 7.1 7.2 7.3 7.4 8.0 8.1 8.2 8.3 8.4; do \
	echo Checking PHP $$phpvers compatibility ; \
	vendor/bin/phpcs --colors --standard=PHPCompatibility --runtime-set testVersion $$phpvers src/ tests/ ; \
	done

psalmanalysis: tests/Interop/AccountData.php
	vendor-bin/psalm/vendor/bin/psalm --threads=8 --no-cache --report=testreports/psalm.txt --report-show-info=true --no-diff $(PSALM_XOPTIONS)

tests: tests-interop unittests
	vendor/bin/phpcov merge --html testreports/coverage testreports

.PHONY: unittests
unittests: tests/Unit/phpunit.xml
	@echo
	@echo  ==========================================================
	@echo "                   EXECUTING UNIT TESTS"
	@echo  ==========================================================
	@echo
	@mkdir -p testreports/unit
	vendor/bin/phpunit -c tests/Unit/phpunit.xml

.PHONY: tests-interop
tests-interop: tests/Interop/phpunit.xml tests/Interop/AccountData.php
	@echo
	@echo  ==========================================================
	@echo "       EXECUTING CARDDAV INTEROPERABILITY TESTS"
	@echo  ==========================================================
	@echo
	@mkdir -p testreports/interop
	vendor/bin/phpunit -c tests/Interop/phpunit.xml

doc:
	rm -rf $(DOCDIR)
	phpDocumentor.phar -d src/ -t $(DOCDIR) --title="CardDAV Client Library" --setting=graphs.enabled=true --validate
	[ -d ../carddavclient-pages ] && rsync -r --delete --exclude .git doc/api/ ../carddavclient-pages

# For github CI system - if AccountData.php is not available, create from AccountData.php.dist
tests/Interop/AccountData.php: | tests/Interop/AccountData.php.dist
	cp $| $@

.PHONY: codecov-upload
codecov-upload:
	if [ -n "$$CODECOV_TOKEN" ]; then \
		curl -s https://codecov.io/bash >testreports/codecov.sh; \
		bash testreports/codecov.sh -F unittests -f testreports/unit/clover.xml -n 'Carddavclient unit test coverage'; \
		bash testreports/codecov.sh -F interop -f testreports/interop/clover.xml -n 'Carddavclient interoperability test coverage'; \
	else \
		echo "Error: Set CODECOV_TOKEN environment variable first"; \
		exit 1; \
	fi
