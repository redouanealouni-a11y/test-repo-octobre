<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion de Caisse Régie - Version PHP/PostgreSQL</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <style>
        .sidebar-active { background-color: #3b82f6; color: white; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: #fefefe; margin: 5% auto; border-radius: 8px; width: 90%; max-width: 600px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .modal-header { padding: 1rem; border-bottom: 1px solid #e5e7eb; cursor: move; }
        .modal-body { padding: 1rem; }
        .chart-container { height: 400px; }
        @media print { 
            .no-print { display: none !important; } 
            body { margin: 0; padding: 0; }
            .print-full-width { width: 100% !important; margin: 0 !important; }
        }
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        /* Styles pour les onglets des tiers */
        .tiers-tab-content {
            min-height: 300px;
        }
        .tiers-tab {
            transition: all 0.2s ease;
        }
        .tiers-tab.active {
            border-color: #3b82f6 !important;
            color: #3b82f6 !important;
        }
    </style>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-gray-800 text-white flex-shrink-0 no-print">
            <div class="p-6 border-b border-gray-700">
                <h1 class="text-xl font-bold"><i class="fas fa-cash-register mr-2"></i>Caisse Régie</h1>
                <p class="text-xs text-gray-400 mt-1">Version PHP/PostgreSQL</p>
            </div>
            <nav class="mt-6">
                <a href="#" onclick="showSection('dashboard')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item sidebar-active">
                    <i class="fas fa-tachometer-alt mr-3"></i>Tableau de bord
                </a>
                <a href="#" onclick="showSection('transactions')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-exchange-alt mr-3"></i>Transactions
                </a>
                <a href="#" onclick="showSection('tiers')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-users mr-3"></i>Tiers
                </a>
                <a href="#" onclick="showSection('banque')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-university mr-3"></i>Banque
                </a>
                <a href="#" onclick="showSection('caisse')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-cash-register mr-3"></i>Caisse
                </a>
                <a href="#" onclick="showSection('rapports')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-chart-bar mr-3"></i>Rapports
                </a>
                <a href="#" onclick="showSection('parametres')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-cog mr-3"></i>Paramètres
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col">
            <!-- Header -->
            <header class="bg-white shadow-sm p-4 flex justify-between items-center no-print">
                <h2 id="page-title" class="text-2xl font-semibold text-gray-800">Tableau de bord</h2>
                <div class="flex gap-2">
                    <div id="connection-status" class="px-3 py-1 rounded-full text-sm">
                        <i class="fas fa-circle mr-1"></i>
                        <span id="status-text">Connexion...</span>
                    </div>
                    <button onclick="refreshData()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                        <i class="fas fa-sync-alt mr-2"></i>Actualiser
                    </button>
                </div>
            </header>

            <!-- Content Area -->
            <main class="flex-1 p-6 overflow-auto print-full-width">
                <!-- Dashboard Section -->
                <div id="dashboard-section" class="section">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <i class="fas fa-wallet text-blue-600 text-xl"></i>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Solde Total</p>
                                    <p id="total-balance" class="text-2xl font-semibold">
                                        <div class="loading"></div>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center">
                                <div class="p-2 bg-green-100 rounded-lg">
                                    <i class="fas fa-arrow-up text-green-600 text-xl"></i>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Total Recettes</p>
                                    <p id="total-recettes" class="text-2xl font-semibold text-green-600">
                                        <div class="loading"></div>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center">
                                <div class="p-2 bg-red-100 rounded-lg">
                                    <i class="fas fa-arrow-down text-red-600 text-xl"></i>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Total Dépenses</p>
                                    <p id="total-depenses" class="text-2xl font-semibold text-red-600">
                                        <div class="loading"></div>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center">
                                <div class="p-2 bg-yellow-100 rounded-lg">
                                    <i class="fas fa-list text-yellow-600 text-xl"></i>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Transactions</p>
                                    <p id="total-transactions" class="text-2xl font-semibold">
                                        <div class="loading"></div>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="bg-white p-6 rounded-lg shadow">
                            <h3 class="text-lg font-semibold mb-4">Répartition Recettes/Dépenses</h3>
                            <div class="chart-container">
                                <canvas id="repartitionChart"></canvas>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-lg shadow">
                            <h3 class="text-lg font-semibold mb-4">Répartition par Compte</h3>
                            <div class="chart-container">
                                <canvas id="comptesChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-lg shadow mt-6">
                        <h3 class="text-lg font-semibold mb-4">Dernières Transactions</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full table-auto">
                                <thead>
                                    <tr class="bg-gray-50">
                                        <th class="px-4 py-2 text-left">Date</th>
                                        <th class="px-4 py-2 text-left">Type</th>
                                        <th class="px-4 py-2 text-left">Description</th>
                                        <th class="px-4 py-2 text-left">Compte</th>
                                        <th class="px-4 py-2 text-left">Tiers</th>
                                        <th class="px-4 py-2 text-right">Montant</th>
                                    </tr>
                                </thead>
                                <tbody id="recent-transactions">
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <div class="loading mx-auto"></div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Transactions Section -->
                <div id="transactions-section" class="section" style="display: none;">
                    <div class="flex flex-wrap justify-between items-center mb-6 gap-2">
                        <h3 class="text-xl font-semibold">Gestion des Transactions</h3>
                        <div class="flex gap-2">
                            <button onclick="openTransactionModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg no-print">
                                <i class="fas fa-plus mr-2"></i>Nouvelle Transaction
                            </button>
                            <button onclick="openTransferModal()" class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg no-print">
                                <i class="fas fa-exchange-alt mr-2"></i>Virement de fonds
                            </button>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-lg shadow mb-6 no-print">
                        <h4 class="text-lg font-semibold mb-4">Filtres</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
                            <input type="text" id="search-transactions" placeholder="Rechercher..." class="border rounded-lg px-3 py-2" oninput="debouncedApplyTransactionFilters()">
                            <select id="filter-type" class="border rounded-lg px-3 py-2" onchange="applyTransactionFilters()">
                                <option value="">Tous les types</option>
                                <option value="recette">Recettes</option>
                                <option value="depense">Dépenses</option>
                                <option value="virement_debit">Virements (débit)</option>
                                <option value="virement_credit">Virements (crédit)</option>
                            </select>
                            <select id="filter-account" class="border rounded-lg px-3 py-2" onchange="applyTransactionFilters()">
                                <option value="">Tous les comptes</option>
                            </select>
                            <select id="filter-tiers" class="border rounded-lg px-3 py-2" onchange="applyTransactionFilters()">
                                <option value="">Tous les tiers</option>
                            </select>
                            <select id="filter-category" class="border rounded-lg px-3 py-2" onchange="applyTransactionFilters()">
                                <option value="">Toutes les catégories</option>
                            </select>
                            <select id="filter-month" class="border rounded-lg px-3 py-2" onchange="applyTransactionFilters()">
                                <option value="">Tous les mois</option>
                                <option value="1">Janvier</option>
                                <option value="2">Février</option>
                                <option value="3">Mars</option>
                                <option value="4">Avril</option>
                                <option value="5">Mai</option>
                                <option value="6">Juin</option>
                                <option value="7">Juillet</option>
                                <option value="8">Août</option>
                                <option value="9">Septembre</option>
                                <option value="10">Octobre</option>
                                <option value="11">Novembre</option>
                                <option value="12">Décembre</option>
                            </select>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow">
                        <div class="overflow-x-auto">
                            <table class="min-w-full table-auto">
                                <thead>
                                    <tr class="bg-gray-50">
                                        <th class="px-4 py-3 text-left">Date</th>
                                        <th class="px-4 py-3 text-left">Type</th>
                                        <th class="px-4 py-3 text-left">Description</th>
                                        <th class="px-4 py-3 text-left">Compte</th>
                                        <th class="px-4 py-3 text-left">Tiers</th>
                                        <th class="px-4 py-3 text-left">Catégorie</th>
                                        <th class="px-4 py-3 text-right">Montant</th>
                                        <th class="px-4 py-3 text-right">Solde</th>
                                        <th class="px-4 py-3 text-center no-print">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="transactions-table">
                                    <tr>
                                        <td colspan="9" class="text-center py-4">
                                            <div class="loading mx-auto"></div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Autres sections similaires à l'original mais adaptées pour PHP... -->
                <!-- Tiers Section -->
                <div id="tiers-section" class="section" style="display: none;">
                    <div class="mb-6">
                        <div class="flex border-b">
                            <button onclick="showTiersTab('clients')" id="clients-tab" class="px-6 py-3 border-b-2 border-blue-500 text-blue-600 font-medium">
                                <i class="fas fa-user-friends mr-2"></i>Clients
                            </button>
                            <button onclick="showTiersTab('fournisseurs')" id="fournisseurs-tab" class="px-6 py-3 text-gray-500 font-medium">
                                <i class="fas fa-truck mr-2"></i>Fournisseurs
                            </button>
                        </div>
                    </div>

                    <!-- Filtres Tiers -->
                    <div class="bg-white p-6 rounded-lg shadow mb-6 no-print">
                        <h4 class="text-lg font-semibold mb-4">
                            <i class="fas fa-filter mr-2 text-blue-600"></i>Filtres
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                            <input type="text" id="search-tiers" placeholder="Rechercher (nom, code, contact, email, téléphone...)" 
                                   class="border rounded-lg px-3 py-2 col-span-1 lg:col-span-2" 
                                   oninput="debouncedApplyTiersFilters()">
                            
                            <select id="filter-tiers-solde" class="border rounded-lg px-3 py-2" onchange="applyTiersFilters()">
                                <option value="">Tous les soldes</option>
                                <option value="debiteur">Débiteurs (solde > 0)</option>
                                <option value="crediteur">Créditeurs (solde < 0)</option>
                                <option value="equilibre">Équilibrés (solde = 0)</option>
                            </select>
                            
                            <select id="filter-tiers-periode" class="border rounded-lg px-3 py-2" onchange="applyTiersFilters()">
                                <option value="">Toutes les périodes</option>
                                <option value="recent">Récents (30 derniers jours)</option>
                                <option value="mois">Ce mois</option>
                                <option value="trimestre">Ce trimestre</option>
                                <option value="ancien">Plus anciens</option>
                            </select>
                            
                            <select id="filter-tiers-statut" class="border rounded-lg px-3 py-2" onchange="applyTiersFilters()">
                                <option value="">Tous les statuts</option>
                                <option value="actif">Actifs</option>
                                <option value="inactif">Inactifs</option>
                            </select>
                        </div>
                        
                        <!-- Statistiques des filtres -->
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <div class="flex flex-wrap gap-4 text-sm text-gray-600">
                                <span id="tiers-count-total" class="flex items-center">
                                    <i class="fas fa-users mr-1 text-blue-600"></i>
                                    Total: <strong class="ml-1">0</strong>
                                </span>
                                <span id="tiers-count-filtered" class="flex items-center">
                                    <i class="fas fa-filter mr-1 text-green-600"></i>
                                    Affichés: <strong class="ml-1">0</strong>
                                </span>
                                <span id="tiers-solde-total" class="flex items-center">
                                    <i class="fas fa-euro-sign mr-1 text-purple-600"></i>
                                    Solde total: <strong class="ml-1">0,00 €</strong>
                                </span>
                                <button onclick="clearTiersFilters()" class="text-blue-600 hover:text-blue-800 ml-auto">
                                    <i class="fas fa-times mr-1"></i>Effacer les filtres
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Clients Tab -->
                    <div id="clients-content" class="tiers-tab">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-xl font-semibold">Liste des Clients</h3>
                            <button onclick="openTiersModal('client')" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg no-print">
                                <i class="fas fa-plus mr-2"></i>Nouveau Client
                            </button>
                        </div>
                        <div class="bg-white rounded-lg shadow">
                            <div class="overflow-x-auto">
                                <table class="min-w-full table-auto">
                                    <thead>
                                        <tr class="bg-gray-50">
                                            <th class="px-4 py-3 text-left">Code</th>
                                            <th class="px-4 py-3 text-left">Raison Sociale</th>
                                            <th class="px-4 py-3 text-left">Contact</th>
                                            <th class="px-4 py-3 text-left">Téléphone</th>
                                            <th class="px-4 py-3 text-left">Email</th>
                                            <th class="px-4 py-3 text-right">Solde</th>
                                            <th class="px-4 py-3 text-center no-print">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="clients-table">
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <div class="loading mx-auto"></div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Fournisseurs Tab -->
                    <div id="fournisseurs-content" class="tiers-tab" style="display: none;">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-xl font-semibold">Liste des Fournisseurs</h3>
                            <button onclick="openTiersModal('fournisseur')" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg no-print">
                                <i class="fas fa-plus mr-2"></i>Nouveau Fournisseur
                            </button>
                        </div>
                        <div class="bg-white rounded-lg shadow">
                            <div class="overflow-x-auto">
                                <table class="min-w-full table-auto">
                                    <thead>
                                        <tr class="bg-gray-50">
                                            <th class="px-4 py-3 text-left">Code</th>
                                            <th class="px-4 py-3 text-left">Raison Sociale</th>
                                            <th class="px-4 py-3 text-left">Contact</th>
                                            <th class="px-4 py-3 text-left">Téléphone</th>
                                            <th class="px-4 py-3 text-left">Email</th>
                                            <th class="px-4 py-3 text-right">Solde</th>
                                            <th class="px-4 py-3 text-center no-print">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="fournisseurs-table">
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <div class="loading mx-auto"></div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sections Banque et Caisse -->
                <div id="banque-section" class="section" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-semibold">Comptes Bancaires</h3>
                        <button onclick="openAccountModal('banque')" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg no-print">
                            <i class="fas fa-plus mr-2"></i>Nouveau Compte Bancaire
                        </button>
                    </div>
                    <div id="banque-cards" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <!-- Cards will be loaded here -->
                    </div>
                    <div class="bg-white rounded-lg shadow">
                        <div class="p-6">
                            <h4 class="text-lg font-semibold mb-4">Historique des Comptes Bancaires</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full table-auto">
                                    <thead>
                                        <tr class="bg-gray-50">
                                            <th class="px-4 py-3 text-left">Date</th>
                                            <th class="px-4 py-3 text-left">Compte</th>
                                            <th class="px-4 py-3 text-left">Description</th>
                                            <th class="px-4 py-3 text-left">Type</th>
                                            <th class="px-4 py-3 text-right">Montant</th>
                                            <th class="px-4 py-3 text-right">Solde</th>
                                        </tr>
                                    </thead>
                                    <tbody id="banque-transactions">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="caisse-section" class="section" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-semibold">Caisses</h3>
                        <button onclick="openAccountModal('caisse')" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg no-print">
                            <i class="fas fa-plus mr-2"></i>Nouvelle Caisse
                        </button>
                    </div>
                    <div id="caisse-cards" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <!-- Cards will be loaded here -->
                    </div>
                    <div class="bg-white rounded-lg shadow">
                        <div class="p-6">
                            <h4 class="text-lg font-semibold mb-4">Historique des Caisses</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full table-auto">
                                    <thead>
                                        <tr class="bg-gray-50">
                                            <th class="px-4 py-3 text-left">Date</th>
                                            <th class="px-4 py-3 text-left">Caisse</th>
                                            <th class="px-4 py-3 text-left">Description</th>
                                            <th class="px-4 py-3 text-left">Type</th>
                                            <th class="px-4 py-3 text-right">Montant</th>
                                            <th class="px-4 py-3 text-right">Solde</th>
                                        </tr>
                                    </thead>
                                    <tbody id="caisse-transactions">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rapports Section -->
                <div id="rapports-section" class="section" style="display: none;">
                    <h3 class="text-xl font-semibold mb-6">Rapports</h3>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                        <div class="bg-white p-6 rounded-lg shadow">
                            <h4 class="text-lg font-semibold mb-4">Générer un Rapport</h4>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Type de rapport</label>
                                    <select id="rapport-type" class="mt-1 block w-full border rounded-lg px-3 py-2" onchange="togglePeriodeFields()">
                                        <option value="mensuel">Rapport Mensuel</option>
                                        <option value="annuel">Rapport Annuel</option>
                                        <option value="periode">Période Personnalisée</option>
                                    </select>
                                </div>
                                <div id="periode-fields" style="display: none;">
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Date de début</label>
                                            <input type="date" id="rapport-debut" class="mt-1 block w-full border rounded-lg px-3 py-2">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Date de fin</label>
                                            <input type="date" id="rapport-fin" class="mt-1 block w-full border rounded-lg px-3 py-2">
                                        </div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <button onclick="generateReport()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                                        <i class="fas fa-file-alt mr-2"></i>Générer
                                    </button>
                                    <button onclick="exportToPDF()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg">
                                        <i class="fas fa-file-pdf mr-2"></i>Export PDF
                                    </button>
                                </div>
                                <button onclick="exportToExcel()" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg">
                                    <i class="fas fa-file-excel mr-2"></i>Export Excel
                                </button>
                            </div>
                        </div>

                        <div class="bg-white p-6 rounded-lg shadow">
                            <h4 class="text-lg font-semibold mb-4">Résumé Actuel</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span>Total Recettes:</span>
                                    <span id="rapport-recettes" class="font-semibold text-green-600">0,00 €</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Total Dépenses:</span>
                                    <span id="rapport-depenses" class="font-semibold text-red-600">0,00 €</span>
                                </div>
                                <div class="flex justify-between border-t pt-3">
                                    <span class="font-semibold">Solde Final:</span>
                                    <span id="rapport-solde" class="font-bold">0,00 €</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Nombre de transactions:</span>
                                    <span id="rapport-nb-transactions">0</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="rapport-details" class="bg-white rounded-lg shadow" style="display: none;">
                        <div class="p-6">
                            <h4 class="text-lg font-semibold mb-4">Détails du Rapport</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full table-auto">
                                    <thead>
                                        <tr class="bg-gray-50">
                                            <th class="px-4 py-3 text-left">Date</th>
                                            <th class="px-4 py-3 text-left">Type</th>
                                            <th class="px-4 py-3 text-left">Description</th>
                                            <th class="px-4 py-3 text-left">Compte</th>
                                            <th class="px-4 py-3 text-right">Montant</th>
                                        </tr>
                                    </thead>
                                    <tbody id="rapport-table">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Parametres Section -->
                <div id="parametres-section" class="section" style="display: none;">
                    <h3 class="text-xl font-semibold mb-6">Paramètres</h3>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="bg-white p-6 rounded-lg shadow">
                            <h4 class="text-lg font-semibold mb-4">Catégories</h4>
                            <div class="mb-4">
                                <div class="flex gap-2 mb-4">
                                    <input type="text" id="new-category" placeholder="Nouvelle catégorie" class="flex-1 border rounded-lg px-3 py-2">
                                    <button onclick="addCategory()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                                <div id="categories-list" class="space-y-2">
                                    <!-- Categories will be loaded here -->
                                </div>
                            </div>
                        </div>

                        <div class="bg-white p-6 rounded-lg shadow">
                            <h4 class="text-lg font-semibold mb-4">Configuration</h4>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Devise</label>
                                    <select id="currency-setting" class="mt-1 block w-full border rounded-lg px-3 py-2">
                                        <option value="EUR">Euro (€)</option>
                                        <option value="USD">Dollar ($)</option>
                                        <option value="GBP">Livre (£)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom de l'organisation</label>
                                    <input type="text" id="org-name" placeholder="Nom de l'organisation" class="mt-1 block w-full border rounded-lg px-3 py-2">
                                </div>
                                <button onclick="saveSettings()" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg">
                                    <i class="fas fa-save mr-2"></i>Sauvegarder
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-lg shadow mt-6">
                        <h4 class="text-lg font-semibold mb-4">Sauvegarde et Restauration</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <button onclick="exportData()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                                <i class="fas fa-download mr-2"></i>Exporter les données
                            </button>
                            <label class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg cursor-pointer text-center">
                                <i class="fas fa-upload mr-2"></i>Importer les données
                                <input type="file" id="import-data" accept=".json" style="display: none;" onchange="importData(event)">
                            </label>
                            <button onclick="clearAllData()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg">
                                <i class="fas fa-trash mr-2"></i>Effacer toutes les données
                            </button>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modals (identiques à l'original) -->
    <!-- Transaction Modal -->
    <div id="transactionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="text-lg font-semibold">Nouvelle Transaction</h3>
                <button onclick="closeTransactionModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="transactionForm">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Type *</label>
                        <select id="transaction-type" required class="mt-1 block w-full border rounded-lg px-3 py-2">
                            <option value="recette">Recette</option>
                            <option value="depense">Dépense</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Compte *</label>
                        <select id="transaction-account" required class="mt-1 block w-full border rounded-lg px-3 py-2">
                            <option value="">Sélectionner un compte</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Description *</label>
                        <input type="text" id="transaction-description" required class="mt-1 block w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Montant (€) *</label>
                        <input type="number" id="transaction-amount" step="0.01" required class="mt-1 block w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Date</label>
                        <input type="date" id="transaction-date" class="mt-1 block w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Catégorie</label>
                        <select id="transaction-category" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            <option value="">Aucune</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tiers</label>
                        <select id="transaction-tiers" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            <option value="">Aucun tiers</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="closeTransactionModal()" class="px-4 py-2 text-gray-600 border rounded-lg hover:bg-gray-50">
                        Annuler
                    </button>
                    <button type="button" onclick="saveTransaction(false)" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                        Valider et fermer
                    </button>
                    <button type="button" onclick="saveTransaction(true)" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600">
                        Ajouter et continuer
                    </button>
                </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Transfer Modal -->
    <div id="transferModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="text-lg font-semibold">Virement de Fonds</h3>
                <button onclick="closeTransferModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="transferForm">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Compte source *</label>
                            <select id="transfer-from-account" required class="mt-1 block w-full border rounded-lg px-3 py-2">
                                <option value="">Sélectionner le compte source</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Compte destination *</label>
                            <select id="transfer-to-account" required class="mt-1 block w-full border rounded-lg px-3 py-2">
                                <option value="">Sélectionner le compte destination</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Montant (€) *</label>
                        <input type="number" id="transfer-amount" step="0.01" required class="mt-1 block w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Description</label>
                        <input type="text" id="transfer-description" placeholder="Virement de fonds" class="mt-1 block w-full border rounded-lg px-3 py-2">
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="closeTransferModal()" class="px-4 py-2 text-gray-600 border rounded-lg hover:bg-gray-50">
                        Annuler
                    </button>
                    <button type="button" onclick="saveTransfer()" class="px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600">
                        Effectuer le virement
                    </button>
                </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Account Modal -->
    <div id="accountModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="accountModalTitle" class="text-lg font-semibold">Nouveau Compte</h3>
                <button onclick="closeAccountModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="accountForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nom *</label>
                        <input type="text" id="account-name" required class="mt-1 block w-full border rounded-lg px-3 py-2">
                    </div>
                    <div id="bank-field" style="display: none;">
                        <label class="block text-sm font-medium text-gray-700">Banque</label>
                        <input type="text" id="account-bank" class="mt-1 block w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Solde initial (€)</label>
                        <input type="number" id="account-balance" step="0.01" value="0" class="mt-1 block w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea id="account-description" rows="3" class="mt-1 block w-full border rounded-lg px-3 py-2"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="closeAccountModal()" class="px-4 py-2 text-gray-600 border rounded-lg hover:bg-gray-50">
                        Annuler
                    </button>
                    <button type="button" onclick="saveAccount()" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                        Enregistrer
                    </button>
                </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tiers Modal -->
    <div id="tiersModal" class="modal">
        <div class="modal-content" style="max-width: 900px; max-height: 90vh; overflow-y: auto;">
            <div class="modal-header">
                <h3 id="tiersModalTitle" class="text-lg font-semibold">Nouveau Tiers</h3>
                <button onclick="closeTiersModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <!-- Onglets Navigation -->
                <div class="border-b border-gray-200 mb-4">
                    <nav class="flex space-x-6">
                        <button onclick="switchTiersTab('identite')" id="tab-identite" class="tiers-tab py-2 px-1 border-b-2 border-blue-500 text-blue-600 font-medium text-sm">
                            🧾 Identité
                        </button>
                        <button onclick="switchTiersTab('generales')" id="tab-generales" class="tiers-tab py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium text-sm">
                            🏠 Infos générales
                        </button>
                        <button onclick="switchTiersTab('contact')" id="tab-contact" class="tiers-tab py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium text-sm">
                            👤 Contact
                        </button>
                        <button onclick="switchTiersTab('legal')" id="tab-legal" class="tiers-tab py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium text-sm">
                            💼 Légal
                        </button>
                        <button onclick="switchTiersTab('compta')" id="tab-compta" class="tiers-tab py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium text-sm">
                            💳 Comptabilité
                        </button>
                        <button onclick="switchTiersTab('dates')" id="tab-dates" class="tiers-tab py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium text-sm">
                            🗓️ Dates
                        </button>
                        <button onclick="switchTiersTab('autres')" id="tab-autres" class="tiers-tab py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium text-sm">
                            📝 Autres
                        </button>
                    </nav>
                </div>

                <form id="tiersForm">
                    <!-- Onglet 1: Identité -->
                    <div id="content-identite" class="tiers-tab-content">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Code client</label>
                                <input type="text" id="tiers-code" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Famille</label>
                                <input type="text" id="tiers-famille" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Raison sociale / Nom complet *</label>
                                <input type="text" id="tiers-raison-sociale" required class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Adresse principale</label>
                                <textarea id="tiers-adresse" rows="3" class="mt-1 block w-full border rounded-lg px-3 py-2"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Téléphone principal</label>
                                <input type="tel" id="tiers-telephone" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Note interne</label>
                                <textarea id="tiers-note-interne" rows="3" class="mt-1 block w-full border rounded-lg px-3 py-2"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Onglet 2: Informations générales -->
                    <div id="content-generales" class="tiers-tab-content hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Référence</label>
                                <input type="text" id="tiers-reference" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Type de client</label>
                                <select id="tiers-type" class="mt-1 block w-full border rounded-lg px-3 py-2">
                                    <option value="">Sélectionner...</option>
                                    <option value="particulier">Particulier</option>
                                    <option value="societe">Société</option>
                                    <option value="fournisseur">Fournisseur</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Statut</label>
                                <select id="tiers-statut" class="mt-1 block w-full border rounded-lg px-3 py-2">
                                    <option value="actif">Actif</option>
                                    <option value="bloque">Bloqué</option>
                                    <option value="special">Spécial</option>
                                    <option value="groupe">Groupe</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Code postal</label>
                                <input type="text" id="tiers-code-postal" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Ville</label>
                                <input type="text" id="tiers-ville" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Wilaya / Région</label>
                                <input type="text" id="tiers-wilaya" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Adresse de livraison</label>
                                <textarea id="tiers-adresse-livraison" rows="3" class="mt-1 block w-full border rounded-lg px-3 py-2"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Onglet 3: Contact -->
                    <div id="content-contact" class="tiers-tab-content hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Correspondant</label>
                                <input type="text" id="tiers-contact" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Téléphone fixe</label>
                                <input type="tel" id="tiers-telephone-fixe" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Mobile</label>
                                <input type="tel" id="tiers-mobile" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Fax</label>
                                <input type="tel" id="tiers-fax" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">E-mail</label>
                                <input type="email" id="tiers-email" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Site web</label>
                                <input type="url" id="tiers-site-web" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                        </div>
                    </div>

                    <!-- Onglet 4: Informations légales -->
                    <div id="content-legal" class="tiers-tab-content hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Identifiant fiscal</label>
                                <input type="text" id="tiers-identifiant-fiscal" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">NIS</label>
                                <input type="text" id="tiers-nis" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Registre du commerce (RC)</label>
                                <input type="text" id="tiers-siret" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Article d'imposition</label>
                                <input type="text" id="tiers-article-imposition" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                        </div>
                    </div>

                    <!-- Onglet 5: Comptabilité -->
                    <div id="content-compta" class="tiers-tab-content hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Code comptable</label>
                                <input type="text" id="tiers-code-comptable" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Numéro de compte</label>
                                <input type="text" id="tiers-numero-compte" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">RIB / IBAN</label>
                                <input type="text" id="tiers-rib" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Solde actuel</label>
                                <input type="number" step="0.01" id="tiers-solde-actuel" class="mt-1 block w-full border rounded-lg px-3 py-2" readonly>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">TVA</label>
                                <select id="tiers-exoneration-tva" class="mt-1 block w-full border rounded-lg px-3 py-2">
                                    <option value="non">Non exonéré</option>
                                    <option value="oui">Exonéré</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Mode de paiement</label>
                                <select id="tiers-mode-paiement" class="mt-1 block w-full border rounded-lg px-3 py-2">
                                    <option value="">Sélectionner...</option>
                                    <option value="especes">Espèces</option>
                                    <option value="cheque">Chèque</option>
                                    <option value="virement">Virement</option>
                                    <option value="carte">Carte bancaire</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Conditions d'échéance</label>
                                <input type="text" id="tiers-conditions-echeance" class="mt-1 block w-full border rounded-lg px-3 py-2" placeholder="Ex: 30 jours fin de mois">
                            </div>
                        </div>
                    </div>

                    <!-- Onglet Dates importantes -->
                    <div id="content-dates" class="tiers-tab-content hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Date de création</label>
                                <input type="date" id="tiers-date-creation" class="mt-1 block w-full border rounded-lg px-3 py-2" readonly>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Dernière modification</label>
                                <input type="date" id="tiers-date-modification" class="mt-1 block w-full border rounded-lg px-3 py-2" readonly>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Date 1 (libre)</label>
                                <input type="date" id="tiers-date1" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Date 2 (libre)</label>
                                <input type="date" id="tiers-date2" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Date 3 (libre)</label>
                                <input type="date" id="tiers-date3" class="mt-1 block w-full border rounded-lg px-3 py-2">
                            </div>
                        </div>
                    </div>

                    <!-- Onglet Autres informations -->
                    <div id="content-autres" class="tiers-tab-content hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Remarques</label>
                                <textarea id="tiers-notes" rows="4" class="mt-1 block w-full border rounded-lg px-3 py-2"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Mots-clés</label>
                                <input type="text" id="tiers-mots-cles" class="mt-1 block w-full border rounded-lg px-3 py-2" placeholder="Séparés par des virgules">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Solvabilité</label>
                                <select id="tiers-solvabilite" class="mt-1 block w-full border rounded-lg px-3 py-2">
                                    <option value="">Non évaluée</option>
                                    <option value="excellente">Excellente</option>
                                    <option value="bonne">Bonne</option>
                                    <option value="moyenne">Moyenne</option>
                                    <option value="faible">Faible</option>
                                    <option value="risquee">Risquée</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 mt-6 pt-4 border-t">
                        <button type="button" onclick="closeTiersModal()" class="px-4 py-2 text-gray-600 border rounded-lg hover:bg-gray-50">
                            Annuler
                        </button>
                        <button type="button" onclick="saveTiers()" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                            Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="js/main.js"></script>
</body>
</html>