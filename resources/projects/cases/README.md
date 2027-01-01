# Fictional hearings desk

Only fictional records and short fictional text exhibits belong in this local teaching application. This is a technical exercise with an invented workflow. Use a fresh folder. In the SkillPath installation open PowerShell and substitute your extraction path.

    $env:CAPSTONE_AUTOLOAD = (Resolve-Path .\vendor\autoload.php).Path
    Set-Location 'C:\Learning\Fictional cases'
    php setup.php
    php -d display_errors=0 -S 127.0.0.1:8126 -t public

Choose a new disposable passphrase. Input is visible locally. Visit http://127.0.0.1:8126 and sign in as manager. Ctrl+C stops the server. Retain the private directory for subsequent sessions. Do not expose the teaching server publicly.

1. Create one intake and two officer accounts. Sign in as intake. Register a fictional noise complaint between Demo A and Demo B with an assigned officer. The transaction in public/index.php covers the complaint, both parties and the event. Omit a party in a direct request to see why a partial record must be rolled back.
2. Add a small invented .txt record. The handler limits size and encoding, stores text in SQLite and downloads it as an attachment. Inspect the scope closure. Only the originating clerk, assigned officer and manager may see the case and its documents. Try the same document address as the second officer. It must be denied even with a known identifier.
3. As assigned officer, schedule a one-hour hearing in room A. Try a second case in the same room at the same time. Unique indexes protect both the room and officer. The room schedule uses Manila civil time. The event timestamps use UTC.
4. As manager, try archiving an open case. Resolve the case as its assigned officer and try again. Archived records remain readable but cannot accept more events through the workflow. Compare the event sequence with the status field.
5. Export the report and verify that it contains only categories, states and counts. It summarizes the authorized case set. Even aggregate results from tiny groups can be identifying. Never use this teaching build for real case records.
