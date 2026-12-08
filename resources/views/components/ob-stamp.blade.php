{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
{{--
    ob-stamp: rubber stamp for a state ("Clôturé", "Validé"), UI plan phase 4.

    Props
    ─────
    tone    string   red (default) | ok | ink
    thump   bool     Stamp down once (the state just became true).
    Slot             The word, from lang/fr.
--}}
@props(['tone' => 'red', 'thump' => false])

<span {{ $attributes->class(['ob-stamp', 'ob-stamp-ok' => $tone === 'ok', 'ob-stamp-ink' => $tone === 'ink', 'ob-thump' => $thump]) }}>{{ $slot }}</span>
