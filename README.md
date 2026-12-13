# Amigo oculto 2026

Site da família para organizar o amigo-oculto.

- **Front-end:** Tailwind CSS v4 + daisyUI (via CDN), tema "Bengala doce"
- **Back-end:** PHP puro com PDO
- **Banco:** MySQL (InfinityFree)
- **Site:** https://maicon.gt.tc

## Deploy

Todo push na branch `main` publica o site na InfinityFree por FTP
(`.github/workflows/deploy.yml`). O `config.php` com os dados do banco
é gerado no deploy a partir do Secret `FTP_PASSWORD` e nunca vai para o repositório.

## Rodando localmente

1. Copie `config.example.php` para `config.php` e preencha.
2. `php -S localhost:8000`
