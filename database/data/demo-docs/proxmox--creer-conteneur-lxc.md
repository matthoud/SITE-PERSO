Un conteneur LXC partage le noyau de l'hôte : il démarre en quelques secondes et consomme peu de mémoire. Cette procédure crée un conteneur **non privilégié** à partir du modèle Debian.

> Contenu de démonstration : il sert à voir la mise en page et sera supprimé avec `php artisan portal:demo --remove`.

## Télécharger le modèle

Mettez à jour la liste des modèles, puis téléchargez l'image Debian sur le stockage `local`.

```bash
pveam update
pveam available --section system | grep debian
pveam download local debian-12-standard_12.7-1_amd64.tar.zst
```

## Créer le conteneur

Adaptez l'identifiant, le nom d'hôte et les ressources. L'option `nesting=1` est nécessaire pour Docker ou un systemd récent.

```bash
pct create 120 local:vztmpl/debian-12-standard_12.7-1_amd64.tar.zst \
  --hostname web-01 --cores 2 --memory 2048 \
  --rootfs local-lvm:16 --net0 name=eth0,bridge=vmbr0,ip=dhcp \
  --unprivileged 1 --features nesting=1
```

> **Attention.** Un conteneur privilégié donne à root l'accès à l'hôte : gardez `--unprivileged 1` sauf besoin précis.

### Ressources conseillées

| Usage              | Cœurs | Mémoire | Disque |
| ------------------ | ----- | ------- | ------ |
| Petit service web  | 1     | 512 Mo  | 8 Go   |
| Application + base | 2     | 2 Go    | 16 Go  |

## Démarrer et vérifier

Démarrez le conteneur avec `pct start 120`, puis ouvrez une console avec `pct enter 120`.

- [x] Le conteneur démarre
- [ ] Les mises à jour sont appliquées (`apt update && apt full-upgrade`)
