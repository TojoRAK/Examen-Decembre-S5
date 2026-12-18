CREATE TRIGGER IF NOT EXISTS reservation_sans_chevauchement
BEFORE INSERT ON reservation
WHEN NEW.statut = 'CONFIRMEE'
 AND EXISTS (
     SELECT 1
     FROM reservation r
     WHERE r.id_bungalow = NEW.id_bungalow
       AND r.statut = 'CONFIRMEE'
       AND r.arrivee < NEW.depart
       AND r.depart > NEW.arrivee
 )
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;

INSERT INTO reservation (
    id_bungalow, nom_client, email, arrivee, depart,
    adultes, enfants, statut, net, taxe, verse, cree_le
) VALUES (
    1, 'Client A', 'client-a@exemple.test', '2040-01-10', '2040-01-14',
    2, 0, 'CONFIRMEE', 100000, 4000, 30000, '2040-01-01'
);

INSERT INTO reservation (
    id_bungalow, nom_client, email, arrivee, depart,
    adultes, enfants, statut, net, taxe, verse, cree_le
) VALUES (
    1, 'Client B', 'client-b@exemple.test', '2040-01-12', '2040-01-16',
    2, 0, 'CONFIRMEE', 100000, 4000, 30000, '2040-01-01'
);
