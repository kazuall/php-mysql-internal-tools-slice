-- 002_seed_rules.sql
-- Règles initiales pour la classification.
-- LIKE patterns simples — la complexité (regex, ML) viendra plus tard si justifiée.
-- Priorité plus BASSE = appliquée en PREMIER (priority ASC).

INSERT INTO rules (name, pattern, target_tag, priority, active) VALUES
  ('Software SaaS - GitHub',  '%GITHUB%',         'software',  10, 1),
  ('Software SaaS - JetBrains','%JETBRAINS%',     'software',  10, 1),
  ('Cloud - AWS',             '%AMAZON WEB%',     'cloud',     10, 1),
  ('Cloud - Hetzner',         '%HETZNER%',        'cloud',     10, 1),
  ('Shipping - DHL',          '%DHL%',            'shipping',  20, 1),
  ('Shipping - DB Schenker',  '%SCHENKER%',       'shipping',  20, 1),
  ('Travel - Deutsche Bahn',  '%DB VERTRIEB%',    'travel',    30, 1),
  ('Travel - BVG',            '%BVG%',            'travel',    30, 1),
  ('Office - Telekom',        '%TELEKOM%',        'office',    40, 1),
  ('Bank fees',               '%KONTOFUEHRUNG%',  'bank-fee',  50, 1);
