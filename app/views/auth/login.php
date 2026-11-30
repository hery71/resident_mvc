<?php
$title = 'Connexion';
$hideNavigation = true;
$showDeveloperFooter = true;
$custom_style = <<<'CSS'
html { min-height: 100%; }
body { min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; }
.login-content { flex: 1 0 auto; padding-bottom: 2rem; }
body > footer { flex-shrink: 0; margin-top: auto !important; }
CSS;
?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<div class="container mt-5 login-content">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <h4 class="text-center mb-3">
                <?= e($GLOBALS['organisation_name'] ?? '') ?>
            </h4>
            <div class="card">
                <div class="card-body">
                     <div class="text-center mb-3">
                        <img src="/assets/images/logoCFSM2026.png" 
                            alt="Logo" 
                            style="max-width:300px;">
                    </div>
                    <?php if (!empty($_SESSION['error'])): ?>
                        <div class="alert alert-danger">
                            <?= e($_SESSION['error']) ?>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>
                    <form method="post" action="/auth/authenticate">
                        <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
                        <div class="form-group">
                            <label>Login ou Email</label>
                            <input type="text" name="login" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Mot de passe</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button class="btn btn-primary btn-block">
                            Connexion
                        </button>

                    </form>
                </div>
            </div>

        </div>
    </div>
</div> <!-- container -->
<?php require __DIR__ . '/../layout/footer.php'; ?>
