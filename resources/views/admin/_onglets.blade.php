{{-- Onglets communs aux pages de l'administration --}}
<nav class="admin-onglets" aria-label="Administration">
    <a href="{{ url('/Admin') }}" @class(['actif' => request()->is('Admin')])>Tableau de bord</a>
    <a href="{{ url('/Admin/categories') }}" @class(['actif' => request()->is('Admin/categories*')])>Catégories</a>
    <a href="{{ url('/Admin/utilisateurs') }}" @class(['actif' => request()->is('Admin/utilisateurs*')])>Utilisateurs</a>
    <a href="{{ url('/Admin/objets') }}" @class(['actif' => request()->is('Admin/objets*')])>Annonces</a>
    <a href="{{ url('/Admin/paiements') }}" @class(['actif' => request()->is('Admin/paiements*')])>Paiements</a>
</nav>
