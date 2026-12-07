.PHONY: css watch js build

# Разовая сборка стилей (через обновленный gulpfile.js) с минификацией
css:
	npx gulp

# Автоматическая пересборка стилей при изменении .sass или custom .css файлов
watch:
	npx gulp watch

# Сборка JS и Vue в режиме разработки (Laravel Mix)
js:
	npm run dev

# Полная финальная сборка фронтенда (стили + минифицированный JS)
build:
	npx gulp && npm run prod
