# Guia de Customização do Gazela

Este documento fornece instruções completas para customizar o Gazela sem alterar o código principal do sistema.

## Índice

1. [Sistema de Temas](#sistema-de-temas)
2. [Configurações do Site](#configurações-do-site)
3. [Assets e Imagens](#assets-e-imagens)
4. [Templates Twig](#templates-twig)
5. [Sistema de Build](#sistema-de-build)
6. [Configurações de Usuário](#configurações-de-usuário)
7. [Ferramentas de Desenvolvimento](#ferramentas-de-desenvolvimento)
8. [Exemplos Práticos](#exemplos-práticos)
9. [Troubleshooting](#troubleshooting)

---

## Sistema de Temas

### Estrutura de Arquivos

```
sass/                          # Arquivos SCSS fonte
├── apollostage/              # Tema base
│   ├── _variables.scss      # Variáveis de cores
│   ├── _base.scss           # Estilos base
│   └── style.scss           # Arquivo principal
├── meu_tema/                # Seu tema personalizado
│   └── style.scss
└── ...

public/static/styles/         # CSS compilado
├── apollostage/
│   ├── images/              # Imagens do tema
│   └── style.css
├── meu_tema/
│   ├── images/
│   └── style.css
└── ...
```

### Criando um Novo Tema

#### Passo 1: Criar a Estrutura

```bash
# Criar diretório do tema
mkdir sass/meu_tema
mkdir public/static/styles/meu_tema/images
```

#### Passo 2: Definir Variáveis de Cores

Crie o arquivo `sass/meu_tema/style.scss`:

```scss
/* ########################################################################
   MEU TEMA PERSONALIZADO
   ######################################################################## */

// Importar tema base
@use '../apollostage/_variables';

// Atualizar slug de build
variables.$build-slug: variables.$build-slug + " " + "meu_tema";

// Sobrescrever cores de fundo
variables.$back-100: #0a0a0a;      // Fundo mais escuro
variables.$back-200: #1a1a1a;      // Fundo secundário
variables.$back-300: #2a2a2a;      // Fundo terciário
variables.$back-400: #3a3a3a;      // Fundo quaternário
variables.$back-500: #4a4a4a;      // Fundo principal

// Sobrescrever cores de destaque
variables.$midtone-100: #ff6b35;   // Cor de destaque principal
variables.$midtone-200: #f7931e;   // Cor de destaque secundária
variables.$midtone-300: #ffd23f;   // Cor de destaque terciária

// Sobrescrever cores do menu
variables.$menutheme-100: #2c3e50;  // Menu escuro
variables.$menutheme-200: #34495e;  // Menu médio
variables.$menutheme-300: #3498db;  // Menu claro

// Sobrescrever cores de texto
variables.$fore-100: #ecf0f1;     // Texto claro
variables.$fore-200: #bdc3c7;     // Texto médio
variables.$fore-300: #95a5a6;     // Texto escuro

// Cores especiais
variables.$ds-red: #e74c3c;        // Vermelho para erros
variables.$ds-green: #27ae60;       // Verde para sucesso
variables.$ds-yellow: #f1c40f;      // Amarelo para avisos

// Importar estilos base
@use '../apollostage/_base';
```

#### Passo 3: Adicionar Imagens Personalizadas

Copie as imagens necessárias para `public/static/styles/meu_tema/images/`:

```bash
# Logos e ícones personalizados
cp minha_logo.png public/static/styles/meu_tema/images/logo.png
cp meus_icones/*.png public/static/styles/meu_tema/images/
```

#### Passo 4: Compilar o Tema

```bash
# Gerar configuração CSS
make config-css

# Compilar SCSS para CSS
make css
```

### Variáveis de Cores Disponíveis

#### Cores de Fundo (back-100 a back-1000)
- `$back-100`: Fundo mais escuro
- `$back-200`: Fundo secundário
- `$back-300`: Fundo terciário
- `$back-400`: Fundo quaternário
- `$back-500`: Fundo principal
- `$back-600`: Fundo claro
- `$back-700`: Fundo mais claro
- `$back-800`: Fundo muito claro
- `$back-900`: Fundo quase branco
- `$back-1000`: Fundo branco

#### Cores de Destaque (midtone-100 a midtone-1000)
- `$midtone-100`: Cor de destaque mais escura
- `$midtone-200`: Cor de destaque escura
- `$midtone-300`: Cor de destaque média
- `$midtone-400`: Cor de destaque clara
- `$midtone-500`: Cor de destaque principal
- `$midtone-600`: Cor de destaque secundária
- `$midtone-700`: Cor de destaque terciária
- `$midtone-800`: Cor de destaque quaternária
- `$midtone-900`: Cor de destaque quinternária
- `$midtone-1000`: Cor de destaque mais clara

#### Cores do Menu (menutheme-100 a menutheme-1000)
- `$menutheme-100`: Menu mais escuro
- `$menutheme-200`: Menu escuro
- `$menutheme-300`: Menu médio
- `$menutheme-400`: Menu claro
- `$menutheme-500`: Menu principal
- `$menutheme-600`: Menu secundário
- `$menutheme-700`: Menu terciário
- `$menutheme-800`: Menu quaternário
- `$menutheme-900`: Menu quinternário
- `$menutheme-1000`: Menu mais claro

#### Cores de Texto (fore-100 a fore-1000)
- `$fore-100`: Texto mais escuro
- `$fore-200`: Texto escuro
- `$fore-300`: Texto médio
- `$fore-400`: Texto claro
- `$fore-500`: Texto principal
- `$fore-600`: Texto secundário
- `$fore-700`: Texto terciário
- `$fore-800`: Texto quaternário
- `$fore-900`: Texto quinternário
- `$fore-1000`: Texto mais claro

#### Cores Especiais
- `$ds-red`: Vermelho para erros
- `$ds-green`: Verde para sucesso
- `$ds-yellow`: Amarelo para avisos
- `$ds-goldenrod`: Dourado para destaques
- `$ds-neutral-300`: Neutro claro
- `$ds-neutral-400`: Neutro médio
- `$ds-neutral-500`: Neutro escuro
- `$ds-black`: Preto
- `$ds-gray-05`: Cinza muito escuro
- `$ds-gray-62`: Cinza médio
- `$ds-gray-92`: Cinza claro

---

## Configurações do Site

### Arquivo de Configuração Principal

O arquivo `lib/config.php` contém todas as configurações do site. Para produção, use `lib/override.config.php`:

```php
<?php
// lib/override.config.php

// Configurações básicas do site
define('SITE_NAME', 'Meu Site Personalizado');
define('SITE_HOST', 'meusite.com');
define('SITE_URL', 'https://meusite.com');
define('SITE_LAUNCH_YEAR', 2024);

// Configurações de assets
define('STATIC_SERVER', '/static');
define('SHOW_LOGO', true);

// Configurações de logo
define('QRCODE_LOGO', __DIR__ . '/../public/android-chrome-192x192.png');
define('USER_DEFAULT_AVATAR', STATIC_SERVER . '/common/avatars/default.png');

// Configurações de avatar
define('AVATAR_WIDTH', 150);

// Configurações de upload
define('PRIMARY_MEDIA', 'audio');
define('CATEGORY', [
    'Música',
    'Aplicativos',
    'E-Books',
    'Audiobooks',
    'Vídeos Educativos',
    'Comédia',
    'Quadrinhos'
]);

// Configurações de cache
define('CACHE_BULK_FLUSH', 500);
```

### Configurações Visuais Importantes

```php
// Exibir logo nas páginas públicas
define('SHOW_LOGO', true);

// Logo para QR Code (MFA)
define('QRCODE_LOGO', '/caminho/para/logo.png');

// Avatar padrão dos usuários
define('USER_DEFAULT_AVATAR', '/static/common/avatars/default.png');

// Largura dos avatares
define('AVATAR_WIDTH', 150);

// Largura do mapa de artistas similares
define('SIMILAR_WIDTH', 720);
define('SIMILAR_HEIGHT', 500);

// Número de colunas na toolbox de tags oficiais
define('TAG_OFFICIAL_COLUMNS', 4);
```

---

## Assets e Imagens

### Estrutura de Assets

```
public/
├── android-chrome-192x192.png    # Ícone Android
├── android-chrome-512x512.png    # Ícone Android grande
├── apple-touch-icon.png          # Ícone Apple
├── favicon.ico                   # Favicon
├── mstile-150x150.png           # Ícone Windows
├── site.webmanifest             # Manifesto web
├── browserconfig.xml            # Configuração browser
└── static/
    ├── styles/
    │   └── [tema]/
    │       └── images/
    │           ├── logo.png
    │           ├── leechers.png
    │           ├── seeders.png
    │           └── snatched.png
    └── common/
        └── avatars/
            └── default.png
```

### Personalizando Ícones e Logos

#### 1. Favicons e Ícones do Site

```bash
# Substituir favicon
cp meu_favicon.ico public/favicon.ico

# Substituir ícone Apple
cp meu_apple_icon.png public/apple-touch-icon.png

# Substituir ícones Android
cp meu_android_192.png public/android-chrome-192x192.png
cp meu_android_512.png public/android-chrome-512x512.png

# Substituir ícone Windows
cp meu_windows_icon.png public/mstile-150x150.png
```

#### 2. Logo do Tema

```bash
# Para cada tema
cp minha_logo.png public/static/styles/apollostage/images/logo.png
cp minha_logo.png public/static/styles/meu_tema/images/logo.png
```

#### 3. Ícones de Status

```bash
# Ícones de seeders, leechers e snatched
cp meus_icones/leechers.png public/static/styles/[tema]/images/leechers.png
cp meus_icones/seeders.png public/static/styles/[tema]/images/seeders.png
cp meus_icones/snatched.png public/static/styles/[tema]/images/snatched.png
```

### Configurando Web Manifest

Edite `public/site.webmanifest`:

```json
{
    "name": "Meu Site Personalizado",
    "short_name": "MeuSite",
    "icons": [
        {
            "src": "/android-chrome-192x192.png",
            "sizes": "192x192",
            "type": "image/png"
        },
        {
            "src": "/android-chrome-512x512.png",
            "sizes": "512x512",
            "type": "image/png"
        }
    ],
    "theme_color": "#ff6b35",
    "background_color": "#0a0a0a",
    "display": "standalone"
}
```

### Configurando Browser Config

Edite `public/browserconfig.xml`:

```xml
<?xml version="1.0" encoding="utf-8"?>
<browserconfig>
    <msapplication>
        <tile>
            <square150x150logo src="/mstile-150x150.png"/>
            <TileColor>#ff6b35</TileColor>
        </tile>
    </msapplication>
</browserconfig>
```

---

## Templates Twig

### Estrutura de Templates

```
templates/
├── macro/                      # Macros reutilizáveis
│   ├── form.twig
│   ├── header.twig
│   └── paranoia.twig
├── index/                      # Layouts principais
│   ├── public-header.twig
│   ├── public.twig
│   └── private.twig
├── user/                       # Templates de usuário
│   └── setting/
│       └── appearance.twig
└── [seção]/                    # Templates por seção
    ├── index.twig
    ├── create.twig
    └── edit.twig
```

### Customizando Templates

#### 1. Sobrescrever Template Existente

Para customizar um template específico, copie-o para um local personalizado:

```bash
# Copiar template original
cp templates/index/public-header.twig templates/index/public-header-custom.twig

# Editar o template
nano templates/index/public-header-custom.twig
```

#### 2. Usando Macros

Os macros permitem reutilizar código entre templates:

```twig
{# templates/macro/form.twig #}
{%- macro checked(flag) -%}
    {%- if flag %} checked{% endif -%}
{%- endmacro %}

{%- macro selected(flag) -%}
    {%- if flag %} selected{% endif -%}
{%- endmacro %}
```

Uso nos templates:

```twig
{# templates/user/setting/appearance.twig #}
{% from 'macro/form.twig' import checked, selected %}

<input type="checkbox" name="opcao"{{ checked(usuario.temOpcao) }} />
<select name="tema">
    <option value="1"{{ selected(tema.id == 1) }}>Tema 1</option>
    <option value="2"{{ selected(tema.id == 2) }}>Tema 2</option>
</select>
```

#### 3. Variáveis do Site

Use constantes do site nos templates:

```twig
{# Exibir nome do site #}
<h1>{{ constant('SITE_NAME') }}</h1>

{# Exibir URL do site #}
<a href="{{ constant('SITE_URL') }}">Voltar ao início</a>

{# Exibir servidor de assets #}
<img src="{{ constant('STATIC_SERVER') }}/images/logo.png" alt="Logo" />
```

### Exemplo de Template Personalizado

```twig
{# templates/index/public-header-custom.twig #}
{%- from 'macro/header.twig' import scss, script -%}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width" />
    <meta name="referrer" content="same-origin" />
    <title>{{ page_title }} - {{ constant('SITE_NAME') }}</title>
    
    {# Favicons personalizados #}
    <link rel="shortcut icon" href="/favicon.ico" />
    <link rel="apple-touch-icon" href="/apple-touch-icon.png" />
    
    {# CSS do tema #}
    {{ scss('public/style.css') }}
    
    {# JavaScript #}
    {% for js in script %}
        {{ script(js) }}
    {% endfor %}
    
    {# CSS personalizado adicional #}
    <style>
        .header-custom {
            background: linear-gradient(45deg, #ff6b35, #f7931e);
            color: white;
            padding: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div id="maincontent">
        <header class="header-custom">
            <h1>{{ constant('SITE_NAME') }}</h1>
            <p>Seu site personalizado</p>
        </header>
```

---

## Sistema de Build

### Comandos de Build

```bash
# Gerar configuração CSS
make config-css

# Compilar SCSS para CSS
make css

# Gerar galeria de previews dos temas
make stylesheet-gallery

# Limpar cache do Twig
make twig-flush

# Verificar sintaxe PHP
make check-php

# Lint CSS
make lint-css

# Lint JavaScript
make lint-js

# Lint PHP
make lint-php

# Lint templates Twig
make lint-twig

# Lint arquivos staged
make lint-staged

# Reformat arquivos staged
make reformat-staged
```

### Processo de Build Detalhado

#### 1. Configuração CSS

O comando `make config-css` executa `bin/config-css` que gera um arquivo JSON com as configurações:

```json
{
    "SITE_HOST": "meusite.com",
    "SITE_NAME": "Meu Site",
    "SITE_URL": "https://meusite.com",
    "STATIC_SERVER": "/static"
}
```

#### 2. Compilação SCSS

O comando `make css` executa `bin/build-scss.mjs` que:

1. Lê o arquivo de configuração JSON
2. Compila cada arquivo SCSS em `sass/`
3. Injeta as variáveis de configuração
4. Gera CSS compilado em `public/static/styles/`
5. Cria source maps para debug

#### 3. Galeria de Previews

O comando `make stylesheet-gallery` executa `bin/build-stylesheet-gallery.mjs` que:

1. Usa Puppeteer para capturar screenshots
2. Gera previews em `public/static/stylespreview/`
3. Cria thumbnails para a galeria
4. Remove arquivos temporários

### Configuração de Desenvolvimento

Para desenvolvimento, configure o ambiente:

```bash
# Instalar dependências Node.js
npm install

# Instalar dependências PHP
composer install

# Configurar Docker (se usando)
docker-compose up -d

# Compilar CSS
make css
```

### Configuração de Produção

Para produção:

```bash
# Instalar dependências de produção
composer install --no-dev --optimize-autoloader

# Compilar CSS em modo produção
NODE_ENV=production make css

# Configurar cache
make twig-flush
```

---

## Configurações de Usuário

### Interface de Aparência

Os usuários podem personalizar a aparência através de `templates/user/setting/appearance.twig`:

#### Funcionalidades Disponíveis

1. **Seleção de Tema**: Dropdown com todos os temas disponíveis
2. **Galeria de Temas**: Preview visual dos temas
3. **CSS Externo**: URL para stylesheet personalizado
4. **OpenDyslexic**: Fonte para usuários com dislexia

#### Como Funciona

```twig
{# Seleção de tema #}
<select name="stylesheet" id="stylesheet">
    {% for sheet in stylesheets %}
        <option value="{{ sheet.id }}"{{ selected(sheet.id == stylesheet.styleId) }}>
            {{ sheet.name }}
        </option>
    {% endfor %}
</select>

{# Galeria de previews #}
<div id="css_gallery">
    {% for sheet in stylesheets %}
        <div class="preview_wrapper">
            <div class="preview_image" name="{{ sheet.css_name }}">
                <a href="{{ constant('STATIC_SERVER') }}/stylespreview/full_{{ sheet.css_name }}.png" target="_blank">
                    <img src="{{ constant('STATIC_SERVER') }}/stylespreview/thumb_{{ sheet.css_name }}.png" alt="{{ sheet.css_name }}" />
                </a>
            </div>
            <p class="preview_name">
                <label>
                    <input type="radio" name="stylesheet_gallery" value="{{ sheet.id }}" /> 
                    {{ sheet.name }}
                </label>
            </p>
        </div>
    {% endfor %}
</div>

{# CSS externo #}
<input type="text" size="40" name="styleurl" id="styleurl" value="{{ stylesheet.styleUrl }}" />
```

### Cache de Estilos

O sistema mantém cache de estilos por usuário:

- **Chave de cache**: `u_ss2_%d` (onde %d é o ID do usuário)
- **Duração**: Indefinida (até flush manual)
- **Conteúdo**: ID do tema, nome, URL CSS, tema (dark/light)

### Funcionalidades Especiais

#### OpenDyslexic

```twig
<input type="checkbox" name="useopendyslexic" id="useopendyslexic"{{ checked(user.option('UseOpenDyslexic')) }} />
<label for="useopendyslexic">Habilitar fonte OpenDyslexic</label>
```

#### Audit Trail (Staff)

```twig
{% if viewer.isStaff %}
    <input type="checkbox" name="audit-trail-hidden" {{ checked(user.hasAttr('audit-trail-hidden')) }} />
    <label>Histórico (notas da staff) nos perfis de usuário é colapsado por padrão</label>
{% endif %}
```

---

## Ferramentas de Desenvolvimento

### Visualização de Cores

Use `bin/view-palette` para visualizar paletas de cores:

```bash
# Visualizar paleta de um tema
python bin/view-palette sass/meu_tema/_variables.scss

# Visualizar paleta do tema base
python bin/view-palette sass/apollostage/_variables.scss
```

### Linting e Validação

#### CSS/SCSS

```bash
# Lint CSS
make lint-css

# Lint arquivos específicos
npx stylelint --config misc/stylelint.json sass/meu_tema/style.scss
```

#### JavaScript

```bash
# Lint JavaScript
make lint-js

# Lint arquivo específico
npx eslint -c misc/eslint.config.mjs public/static/functions/meu_script.js
```

#### PHP

```bash
# Lint PHP
make lint-php

# Lint arquivo específico
vendor/bin/phpcs app/MeuArquivo.php
vendor/bin/phpstan analyze --configuration=misc/phpstan.neon app/MeuArquivo.php
```

#### Templates Twig

```bash
# Lint templates Twig
make lint-twig

# Lint template específico
bin/twig-parse templates/meu_template.twig
```

### Debug e Desenvolvimento

#### Modo Debug

```php
// lib/override.config.php
define('DEBUG_MODE', true);
define('DEBUG_WARNINGS', true);
```

#### Cache de Twig

```bash
# Limpar cache do Twig
make twig-flush

# Ou manualmente
rm -rf cache/twig/*
```

#### Source Maps

Para debug CSS, os source maps são gerados automaticamente em desenvolvimento:

```scss
// sass/meu_tema/style.scss
// Source map será gerado em public/static/styles/meu_tema/style.css.map
```

### Ferramentas de Análise

#### PHPStan

```bash
# Análise estática
make phpstan-analyse

# Gerar baseline
make phpstan-baseline
```

#### Testes

```bash
# Executar testes
make test

# Gerar cobertura
make coverage
```

---

## Exemplos Práticos

### Exemplo 1: Criando um Tema Escuro Personalizado

#### 1. Criar Estrutura

```bash
mkdir sass/tema_escuro
mkdir public/static/styles/tema_escuro/images
```

#### 2. Definir Cores

```scss
// sass/tema_escuro/style.scss
@use '../apollostage/_variables';

variables.$build-slug: variables.$build-slug + " " + "tema_escuro";

// Fundos muito escuros
variables.$back-100: #000000;
variables.$back-200: #111111;
variables.$back-300: #222222;
variables.$back-400: #333333;
variables.$back-500: #444444;

// Destaques em azul
variables.$midtone-100: #0d47a1;
variables.$midtone-200: #1565c0;
variables.$midtone-300: #1976d2;
variables.$midtone-400: #1e88e5;
variables.$midtone-500: #2196f3;

// Menu em tons de azul escuro
variables.$menutheme-100: #0d47a1;
variables.$menutheme-200: #1565c0;
variables.$menutheme-300: #1976d2;

// Texto claro
variables.$fore-100: #ffffff;
variables.$fore-200: #e0e0e0;
variables.$fore-300: #bdbdbd;

@use '../apollostage/_base';
```

#### 3. Adicionar Logo

```bash
cp minha_logo_escura.png public/static/styles/tema_escuro/images/logo.png
```

#### 4. Compilar

```bash
make css
```

### Exemplo 2: Personalizando Branding Completo

#### 1. Configurar Site

```php
// lib/override.config.php
define('SITE_NAME', 'Meu Tracker Personalizado');
define('SITE_HOST', 'meutracker.com');
define('SITE_URL', 'https://meutracker.com');
define('SHOW_LOGO', true);
```

#### 2. Substituir Favicons

```bash
# Gerar favicons personalizados (usando ferramenta online)
# Salvar como:
cp favicon.ico public/favicon.ico
cp apple-touch-icon.png public/apple-touch-icon.png
cp android-chrome-192x192.png public/android-chrome-192x192.png
cp android-chrome-512x512.png public/android-chrome-512x512.png
cp mstile-150x150.png public/mstile-150x150.png
```

#### 3. Atualizar Manifestos

```json
// public/site.webmanifest
{
    "name": "Meu Tracker Personalizado",
    "short_name": "MeuTracker",
    "theme_color": "#2196f3",
    "background_color": "#000000"
}
```

```xml
<!-- public/browserconfig.xml -->
<TileColor>#2196f3</TileColor>
```

#### 4. Personalizar Avatar Padrão

```bash
cp meu_avatar_padrao.png public/static/common/avatars/default.png
```

### Exemplo 3: CSS Externo Personalizado

#### 1. Criar CSS Personalizado

```css
/* public/static/css/personalizado.css */
:root {
    --cor-principal: #ff6b35;
    --cor-secundaria: #f7931e;
    --fundo-escuro: #0a0a0a;
}

.header-custom {
    background: linear-gradient(45deg, var(--cor-principal), var(--cor-secundaria));
    color: white;
    padding: 20px;
    text-align: center;
    border-radius: 10px;
    margin: 10px;
}

.logo-custom {
    max-height: 60px;
    filter: drop-shadow(2px 2px 4px rgba(0,0,0,0.3));
}

.botao-custom {
    background: var(--cor-principal);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.botao-custom:hover {
    background: var(--cor-secundaria);
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}
```

#### 2. Configurar URL Externa

No painel do usuário, definir:
```
URL do CSS externo: /static/css/personalizado.css
```

### Exemplo 4: Template Personalizado

#### 1. Criar Header Personalizado

```twig
{# templates/index/public-header-personalizado.twig #}
{%- from 'macro/header.twig' import scss, script -%}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width" />
    <meta name="referrer" content="same-origin" />
    <title>{{ page_title }} - {{ constant('SITE_NAME') }}</title>
    
    <link rel="shortcut icon" href="/favicon.ico" />
    <link rel="apple-touch-icon" href="/apple-touch-icon.png" />
    
    {{ scss('public/style.css') }}
    
    {% for js in script %}
        {{ script(js) }}
    {% endfor %}
    
    <style>
        .header-personalizado {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header-personalizado::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }
        
        .header-personalizado h1 {
            position: relative;
            z-index: 1;
            margin: 0;
            font-size: 2.5em;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .header-personalizado p {
            position: relative;
            z-index: 1;
            margin: 10px 0 0 0;
            font-size: 1.2em;
            opacity: 0.9;
        }
        
        .logo-personalizado {
            position: relative;
            z-index: 1;
            max-height: 80px;
            margin-bottom: 20px;
            filter: drop-shadow(3px 3px 6px rgba(0,0,0,0.4));
        }
    </style>
</head>
<body>
    <div id="maincontent">
        <header class="header-personalizado">
            <img src="{{ constant('STATIC_SERVER') }}/images/logo.png" alt="Logo" class="logo-personalizado" />
            <h1>{{ constant('SITE_NAME') }}</h1>
            <p>Bem-vindo ao seu tracker personalizado</p>
        </header>
```

#### 2. Usar o Template

Para usar este template, você precisaria modificar o código PHP que renderiza o header, ou criar uma versão personalizada do sistema de templates.

---

## Troubleshooting

### Problemas Comuns

#### 1. CSS Não Compila

**Problema**: Erro ao compilar SCSS
```
Error: Unknown config key: SITE_NAME
```

**Solução**:
```bash
# Gerar configuração CSS primeiro
make config-css

# Depois compilar
make css
```

#### 2. Tema Não Aparece na Lista

**Problema**: Tema criado não aparece no dropdown

**Solução**:
1. Verificar se o CSS foi compilado: `public/static/styles/meu_tema/style.css`
2. Verificar se existe na tabela `stylesheets` do banco
3. Limpar cache: `make twig-flush`

#### 3. Imagens Não Carregam

**Problema**: Imagens do tema não aparecem

**Solução**:
```bash
# Verificar permissões
chmod -R 755 public/static/styles/

# Verificar se arquivos existem
ls -la public/static/styles/meu_tema/images/
```

#### 4. CSS Externo Não Funciona

**Problema**: CSS externo não é aplicado

**Solução**:
1. Verificar se a URL está correta
2. Verificar se o arquivo existe e é acessível
3. Verificar CORS se for de outro domínio
4. Limpar cache do navegador

#### 5. Template Não Renderiza

**Problema**: Template personalizado não é usado

**Solução**:
1. Verificar sintaxe Twig: `bin/twig-parse templates/meu_template.twig`
2. Verificar se o template está sendo incluído corretamente
3. Limpar cache: `make twig-flush`

### Logs e Debug

#### Habilitar Debug

```php
// lib/override.config.php
define('DEBUG_MODE', true);
define('DEBUG_WARNINGS', true);
```

#### Verificar Logs

```bash
# Logs do PHP
tail -f /var/log/php/error.log

# Logs do Nginx
tail -f /var/log/nginx/error.log

# Logs do Docker (se usando)
docker-compose logs -f web
```

#### Verificar Cache

```bash
# Status do cache
docker-compose exec web php -r "echo 'Cache status: ' . (class_exists('Memcached') ? 'OK' : 'ERRO') . PHP_EOL;"

# Limpar cache manualmente
docker-compose exec web php -r "echo 'Cache limpo' . PHP_EOL;"
```

### Performance

#### Otimizações CSS

```scss
// Usar variáveis CSS nativas para melhor performance
:root {
    --cor-principal: #ff6b35;
    --cor-secundaria: #f7931e;
}

.meu-elemento {
    color: var(--cor-principal);
    background: var(--cor-secundaria);
}
```

#### Minificação

```bash
# Compilar em modo produção (minificado)
NODE_ENV=production make css
```

#### Cache de Assets

```nginx
# nginx.conf
location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg)$ {
    expires 1y;
    add_header Cache-Control "public, immutable";
}
```

### Segurança

#### Validação de CSS Externo

```php
// Validar URL CSS externa
function validateExternalCSS($url) {
    $parsed = parse_url($url);
    
    // Permitir apenas HTTP/HTTPS
    if (!in_array($parsed['scheme'], ['http', 'https'])) {
        return false;
    }
    
    // Validar domínio se necessário
    $allowedDomains = ['meusite.com', 'cdn.meusite.com'];
    if (!in_array($parsed['host'], $allowedDomains)) {
        return false;
    }
    
    return true;
}
```

#### Sanitização de Templates

```twig
{# Sempre escapar conteúdo dinâmico #}
<h1>{{ constant('SITE_NAME')|e }}</h1>

{# Para conteúdo confiável, usar raw com cuidado #}
<div>{{ conteudo_confiavel|raw }}</div>
```

---

## Conclusão

O sistema de customização do Gazela é robusto e flexível, permitindo personalização completa sem alterar o código principal. Com este guia, você pode:

- Criar temas personalizados com SCSS
- Configurar branding completo do site
- Personalizar templates Twig
- Gerenciar assets estáticos
- Configurar CSS externo
- Usar ferramentas de desenvolvimento

Lembre-se sempre de:
- Fazer backup antes de alterações
- Testar em ambiente de desenvolvimento
- Validar com ferramentas de lint
- Monitorar performance
- Manter segurança em mente

Para mais informações, consulte a documentação oficial do projeto ou os arquivos de exemplo no repositório.
