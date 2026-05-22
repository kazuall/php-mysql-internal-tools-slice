-- 003_add_tag.sql
-- Le `tag` n'existait pas dans le schéma initial.
-- Il a été ajouté lorsque `classify.php` est devenu un besoin réel :
-- les règles produisent un tag (ex: 'shipping', 'software') qu'on
-- veut interroger et indexer comme un attribut de première classe.
--
-- Migration assumée : montre une évolution incrémentale du modèle
-- plutôt qu'un schéma "deviné parfait" du premier coup.

ALTER TABLE transactions
  ADD COLUMN tag VARCHAR(60) NULL AFTER status,
  ADD KEY ix_tag (tag);
