// Panier côté navigateur (provisoire) : sera envoyé au serveur
// qui appellera la procédure passerCommande().
const PANIER = 'panier';

function lirePanier() {
  return JSON.parse(localStorage.getItem(PANIER) || '{}');
}

document.querySelectorAll('.ajouter').forEach((bouton) => {
  bouton.addEventListener('click', () => {
    const panier = lirePanier();
    const id = bouton.dataset.id;
    panier[id] = (panier[id] || 0) + 1;
    localStorage.setItem(PANIER, JSON.stringify(panier));
    bouton.textContent = `Ajouté (${panier[id]})`;
  });
});
