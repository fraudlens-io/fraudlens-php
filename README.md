# fraudlens-php

Thin **PHP** server client for [FraudLens](https://fraudlens.io) — `fk_sk_*` only.

```bash
composer require fraudlens-io/fraudlens-php
```

```php
$fl = new Frod\Client(getenv('FRAUDLENS_SECRET_KEY'));
$res = $fl->assess([
  'email' => 'user@example.com',
  'session_id' => 'ses_…',
  'user_id' => 'merchant-user-1',
  'context' => ['flow' => 'signup'],
], 'idem-1');
```

Hang first: https://github.com/fraudlens-io/fraudlens-examples/tree/main/hang

MIT · Cloud scoring is proprietary.
