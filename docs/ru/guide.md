# VediSMM для OpenCart

VediSMM для OpenCart отправляет товары и категории каталога в VediSMM как черновики постов. Менеджер магазина может готовить описания в OpenCart и передавать их в публикационный процесс VediSMM без ручного копирования.

## Требования

- OpenCart 4.0 или 4.1.
- PHP 8.1 или новее.
- Аккаунт VediSMM и персональный токен со scope `posts:write`, `posts:publish`, `accounts:read`, `groups:read`.

## Установка

1. Соберите или скачайте `vedismm-opencart-1.0.0.ocmod.zip`.
2. В админке OpenCart откройте Extensions → Installer и загрузите архив.
3. Откройте Extensions → Extensions → Modules, установите VediSMM и нажмите Edit.
4. Укажите API base URL `https://vedismm.ru/api/v1` и вставьте персональный токен.

Официальный маркетплейс: [OpenCart Extension Store](https://www.opencart.com/index.php?route=marketplace/extension).

## Безопасность

Расширение хранит токен VediSMM отдельно в `config_vedismm_api_token` и исключает его из экспортируемых настроек. Запросы публикации используют идемпотентные ключи на основе OpenCart-объекта, версии источника и действия.
