<?php
// admin/includes/modale_mdp.php
// Modale de confirmation par mot de passe COMMUN (pas le mot de passe
// personnel de connexion), requise avant tout enregistrement définitif
// en base. Remplace 9 copies quasi identiques.
//
// Personnalisable avant l'include (optionnel) :
//   $modaleMdpTitre  (défaut : "Confirmer la sauvegarde")
//   $modaleMdpTexte  (défaut : phrase standard, HTML autorisé pour <strong>)
//   $modaleMdpBouton (défaut : "✓ Confirmer et sauvegarder")
$modaleMdpTitre  = $modaleMdpTitre  ?? 'Confirmer la sauvegarde';
$modaleMdpTexte  = $modaleMdpTexte  ?? "Ce n'est pas ton mot de passe personnel de connexion : c'est le mot de passe <strong>commun</strong> de validation, partagé par toute l'équipe, à entrer pour enregistrer toutes les modifications en base de données.";
$modaleMdpBouton = $modaleMdpBouton ?? '✓ Confirmer et sauvegarder';
?>
<div class="modale-overlay" id="modale-mdp" hidden>
  <div class="modale-carte">
    <h2><?= e($modaleMdpTitre) ?></h2>
    <p><?= $modaleMdpTexte ?></p>
    <div class="form-groupe">
      <label for="mdp-confirm">Mot de passe</label>
      <input type="password" id="mdp-confirm" autocomplete="current-password" placeholder="••••••••">
    </div>
    <div class="modale-erreur" id="modale-erreur" hidden></div>
    <div class="modale-actions">
      <button class="modale-btn-annuler" id="modale-annuler">Annuler</button>
      <button class="modale-btn-valider" id="modale-valider"><?= e($modaleMdpBouton) ?></button>
    </div>
  </div>
</div>
