#!/usr/bin/env python3
#
# OpenBrigade
# Copyright (C) 2026 Maximilian NEU
#
# This program is free software; you can redistribute it and/or modify
# it under the terms of the GNU General Public License as published by
# the Free Software Foundation; either version 2 of the License, or
# (at your option) any later version.
#
# This program is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
# GNU General Public License for more details.
#
# You should have received a copy of the GNU General Public License
# along with this program; if not, see <https://www.gnu.org/licenses/>.
#
# Publishes docs/ to the GitHub wiki (https://github.com/NewhostGH/OpenBrigade/wiki): every
# English page (docs/<path>.md) and its French one (docs/fr/<path>.md) under the wiki page names
# of PAGES, links between docs rewritten to wiki pages, other relative links to the repository.
#   python3 scripts/wiki.py <wiki checkout>     # then commit and push the wiki checkout
import os
import re
import sys

REPO = 'https://github.com/NewhostGH/OpenBrigade'
RAW = 'https://raw.githubusercontent.com/NewhostGH/OpenBrigade/main'

# docs path → (English page, French page)
PAGES = {
    'README.md': ('Home', 'Accueil'),
    'admin/api.md': ('API', 'API-import-export'),
    'admin/backup-and-restore.md': ('Backup-and-restore', 'Sauvegarde-et-restauration'),
    'admin/database-migration.md': ('Database-migration', 'Migration-de-la-base-de-données'),
    'admin/document-templates.md': ('Document-templates', 'Modèles-de-documents'),
    'admin/environments.md': ('Environments', 'Environnements'),
    'admin/gdpr.md': ('GDPR', 'RGPD'),
    'admin/geolocation.md': ('Geolocation', 'Géolocalisation'),
    'admin/installation.md': ('Installation', 'Installation-du-serveur'),
    'admin/maintenance.md': ('Maintenance', 'Maintenance-et-commandes'),
    'admin/notifications.md': ('Notifications', 'Envoi-des-notifications'),
    'admin/observability.md': ('Observability', 'Observabilité'),
    'admin/passwords.md': ('Passwords', 'Mots-de-passe'),
    'admin/plugins.md': ('Plugins', 'Extensions'),
    'admin/release-runbook.md': ('Release-runbook', 'Procédure-de-publication'),
    'admin/release-verification.md': ('Release-verification', 'Vérifier-une-publication'),
    'admin/sms.md': ('SMS', 'Passerelles-SMS'),
    'security/hardening.md': ('Hardening', 'Renforcement-de-la-sécurité'),
    'security/ldap.md': ('LDAP', 'Annuaire-LDAP'),
    'security/password-policies.md': ('Password-policies', 'Politiques-de-mot-de-passe'),
    'security/totp.md': ('Two-factor-authentication', 'Double-authentification'),
    'dev/architecture.md': ('Architecture', 'Architecture-du-code'),
    'dev/brand-identity.md': ('Brand-identity', 'Identité-visuelle'),
    'dev/conventions.md': ('Conventions', 'Conventions-de-code'),
    'dev/development.md': ('Development', 'Environnement-de-développement'),
    'dev/plugins.md': ('Plugin-development', 'Développer-une-extension'),
    'dev/versioning.md': ('Versioning', 'Gestion-des-versions'),
    'legal/logo.md': ('Logo', 'Logo-et-licence'),
}

SIDEBAR = [
    ('Administration', 'Administration', ['admin/installation.md', 'admin/environments.md', 'admin/database-migration.md',
        'admin/backup-and-restore.md', 'admin/maintenance.md', 'admin/observability.md', 'admin/notifications.md',
        'admin/sms.md', 'admin/document-templates.md', 'admin/geolocation.md', 'admin/passwords.md', 'admin/gdpr.md',
        'admin/plugins.md', 'admin/api.md', 'admin/release-runbook.md', 'admin/release-verification.md']),
    ('Security', 'Sécurité', ['security/hardening.md', 'security/ldap.md', 'security/password-policies.md', 'security/totp.md']),
    ('Development', 'Développement', ['dev/development.md', 'dev/architecture.md', 'dev/conventions.md',
        'dev/brand-identity.md', 'dev/plugins.md', 'dev/versioning.md']),
    ('Legal', 'Mentions légales', ['legal/logo.md']),
]

LINK = re.compile(r'(!?)\[([^\]]*)\]\(([^)\s]+)\)')


def title(text, fallback):
    m = re.search(r'^# (.+)$', text, re.M)
    return m.group(1).strip() if m else fallback


def rewrite(text, src, lang):
    # Links are relative to the file: docs/<src> in English, docs/fr/<src> in French.
    base = os.path.dirname(src) if lang == 'en' else os.path.join('fr', os.path.dirname(src))

    def repl(m):
        bang, label, target = m.groups()
        if re.match(r'^[a-z]+:|^#', target):
            return m.group(0)
        path, _, anchor = target.partition('#')
        resolved = os.path.normpath(os.path.join(base, path)) if path else src
        doc = resolved[:-1] if resolved.endswith('/') else resolved
        if doc.startswith('fr/'):
            doc = doc[3:]
        key = doc if doc in PAGES else ('README.md' if doc in ('', '.') else None)
        if key is not None:
            page = PAGES[key][0 if lang == 'en' else 1]
            return f'{bang}[{label}]({page}' + (f'#{anchor}' if anchor else '') + ')'
        # Outside the docs: the file in the repository (raw for images).
        repo_path = os.path.normpath(os.path.join('docs', resolved))
        if bang:
            return f'{bang}[{label}]({RAW}/{repo_path})'
        kind = 'tree' if path.endswith('/') or os.path.isdir(repo_path) else 'blob'
        return f'[{label}]({REPO}/{kind}/main/{repo_path}' + (f'#{anchor}' if anchor else '') + ')'

    return LINK.sub(repl, text)


def main(out):
    root = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'docs')
    titles = {'en': {}, 'fr': {}}
    for src, (en, fr) in PAGES.items():
        for lang, page, path in (('en', en, os.path.join(root, src)), ('fr', fr, os.path.join(root, 'fr', src))):
            if not os.path.isfile(path):
                continue
            text = open(path, encoding='utf-8').read()
            titles[lang][src] = title(text, page.replace('-', ' '))
            other = f'[Français]({fr})' if lang == 'en' else f'[English]({en})'
            body = rewrite(text, src, lang)
            with open(os.path.join(out, page + '.md'), 'w', encoding='utf-8') as f:
                f.write(f'<sub>{other}</sub>\n\n{body}')

    lines = []
    for lang, home in (('en', 'Home'), ('fr', 'Accueil')):
        lines.append(f"**[{'English' if lang == 'en' else 'Français'}]({home})**\n")
        for en_head, fr_head, docs in SIDEBAR:
            lines.append(f"\n*{en_head if lang == 'en' else fr_head}*\n")
            for src in docs:
                page = PAGES[src][0 if lang == 'en' else 1]
                lines.append(f"- [{titles[lang].get(src, page.replace('-', ' '))}]({page})")
        lines.append('\n')
    with open(os.path.join(out, '_Sidebar.md'), 'w', encoding='utf-8') as f:
        f.write('\n'.join(lines).rstrip() + '\n')
    with open(os.path.join(out, '_Footer.md'), 'w', encoding='utf-8') as f:
        f.write(f'OpenBrigade · GNU GPL v2 or later · [{REPO}]({REPO}) · '
                'Generated from `docs/` by `scripts/wiki.py`: edit the repository, not the wiki.\n')


if __name__ == '__main__':
    if len(sys.argv) != 2 or not os.path.isdir(sys.argv[1]):
        sys.exit('usage: scripts/wiki.py <wiki checkout>')
    main(sys.argv[1])
