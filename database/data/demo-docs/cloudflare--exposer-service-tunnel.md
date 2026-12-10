Un tunnel Cloudflare publie un service sans ouvrir de port sur le routeur : le connecteur `cloudflared` établit une connexion sortante vers Cloudflare.

> Contenu de démonstration.

## Installer le connecteur

```bash
curl -fsSL https://pkg.cloudflare.com/cloudflare-main.gpg | sudo tee /usr/share/keyrings/cloudflare-main.gpg >/dev/null
echo "deb [signed-by=/usr/share/keyrings/cloudflare-main.gpg] https://pkg.cloudflare.com/cloudflared any main" | sudo tee /etc/apt/sources.list.d/cloudflared.list
sudo apt update && sudo apt install cloudflared
```

## Déclarer le service

Dans le tableau de bord Zero Trust, créez un tunnel, puis ajoutez un nom d'hôte public qui pointe vers le service local, par exemple `http://localhost:8080`.

## Vérifier

```bash
systemctl status cloudflared
```
