
<header class="topbar">

    <div class="topbar-left">

        <button class="menu-toggle" id="menuToggle"
                type="button" aria-label="Abrir menú">

            <i class="bi bi-list"></i>

        </button>

        <div class="system-status">

            <span class="status-dot"></span>

            Sistema activo

        </div>

    </div>

    <div class="topbar-right">

        <div class="system-clock">

            <i class="bi bi-clock"></i>

            <span id="reloj">00:00:00</span>

        </div>

        <div class="user-profile">

            <div class="user-avatar">

                <i class="bi bi-person-fill"></i>

            </div>

            <div>

                <strong>
                    <?= htmlspecialchars($_SESSION['nombre']) ?>
                </strong>

                <small>Administrador</small>

            </div>

        </div>

    </div>

</header>
