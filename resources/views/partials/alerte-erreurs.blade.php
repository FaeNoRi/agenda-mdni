{{--
    Erreurs d'enregistrement (validation ou échec de sauvegarde) renvoyées par back()->withErrors().
    Le formulaire d'événement s'ouvre dans une modale, refermée au retour : sans cette alerte, un
    enregistrement refusé passait inaperçu.
--}}
@if($errors->any())
<div class="alert alert-danger alert-dismissible" role="alert" data-alerte-erreurs>
    <div class="d-flex">
        <div>
            <strong>L'enregistrement n'a pas abouti.</strong>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></a>
    </div>
</div>
@endif
