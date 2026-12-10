Un volume Docker se sauvegarde en le montant dans un conteneur temporaire qui crée une archive.

> Contenu de démonstration.

## Créer l'archive

```bash
docker run --rm -v mon_volume:/source:ro -v "$(pwd)":/backup alpine \
  tar czf /backup/mon_volume.tar.gz -C /source .
```

## Restaurer

```bash
docker run --rm -v mon_volume:/cible -v "$(pwd)":/backup alpine \
  tar xzf /backup/mon_volume.tar.gz -C /cible
```
