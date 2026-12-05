Contributing
============

First of all, **thank you** for contributing.

Bugs or feature requests can be posted online on the GitHub issues section of the project.

Few rules to ease code reviews and merges:

- You MUST follow the [PSR-1](http://www.php-fig.org/psr/psr-1/), [PSR-2](http://www.php-fig.org/psr/psr-2/) and [PSR-4](http://www.php-fig.org/psr/psr-4/).
- You MUST run the test suite.
- You MUST write (or update) unit tests when bugs are fixed or features are added.
- You SHOULD write documentation.

We use [Git-Flow](http://jeffkreeftmeijer.com/2010/why-arent-you-using-git-flow/) to automate our git branching workflow.

To contribute use [Pull Requests](https://help.github.com/articles/using-pull-requests), please, write commit messages that make sense, and rebase your branch before submitting your PR.

May be asked to squash your commits too. This is used to "clean" your Pull Request before merging it, avoiding commits such as fix tests, fix 2, fix 3, etc.

Run test suite
------------

The QA tools (PHPUnit, PHPStan, ECS, Rector, Infection...) are not dependencies of the project: they come with the
[`ghcr.io/spomky-labs/phpqa`](https://github.com/Spomky-Labs/phpqa) Docker image, and
[Castor](https://castor.jolicode.com) runs them in it. Their configuration is in `.ci-tools/`.

* install dependencies: `composer install`
* run tests: `castor phpunit`
* check the code: `castor phpstan`, `castor ecs` and `castor rector`
* fix the coding style and apply the Rector rules: `castor prepare-pr`

`PHP_VERSION=8.2 castor phpunit` runs the tests with another version of PHP.
