Quelques réglages simples réduisent fortement la surface d'attaque d'un serveur SSH.

> Contenu de démonstration.

## Utiliser une clé plutôt qu'un mot de passe

Depuis votre poste, copiez votre clé publique sur le serveur :

```bash
ssh-copy-id utilisateur@serveur
```

## Modifier la configuration

Dans `/etc/ssh/sshd_config` :

```ini
PermitRootLogin no
PasswordAuthentication no
KbdInteractiveAuthentication no
```

Puis vérifiez la syntaxe et rechargez le service :

```bash
sudo sshd -t && sudo systemctl reload ssh
```

> **Attention.** Gardez une session ouverte pendant le test : une erreur de configuration pourrait vous bloquer dehors.
