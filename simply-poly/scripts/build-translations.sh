#!/usr/bin/env sh

set -eu

cd /app

wp i18n make-pot . languages/simply-poly.pot --domain=simply-poly --slug=simply-poly
wp i18n update-po languages/simply-poly.pot languages/simply-poly-uk.po
wp i18n make-mo languages/simply-poly-uk.po languages
wp i18n make-php languages/simply-poly-uk.po languages
