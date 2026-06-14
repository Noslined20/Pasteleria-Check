<?php // admin/_layout_bottom.php ?>
    </div> </main> </div> <script src="https://unpkg.com/lucide@latest"></script>
<script>
    // 1. Inicializar iconos Lucide en toda la página
    lucide.createIcons();

    // 2. Control del Menú Lateral en Móvil
    const sidebar = document.getElementById('sidebar');
    
    function toggleMenu() {
        sidebar.classList.toggle('open');
    }

    // Cerrar menú al hacer clic fuera en móviles
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 1024) {
            const isClickInside = sidebar.contains(e.target) || 
                                 e.target.closest('.menu-toggle');
            
            if (!isClickInside && sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
            }
        }
    });

    // 3. Animación de las Cards al hacer scroll (Opcional, pero se ve "Top")
    const observerOptions = {
        threshold: 0.1
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = "1";
                entry.target.style.transform = "translateY(0)";
            }
        });
    }, observerOptions);

    document.querySelectorAll('.card').forEach(card => {
        card.style.opacity = "0";
        card.style.transform = "translateY(20px)";
        card.style.transition = "all 0.5s ease-out";
        observer.observe(card);
    });
</script>
</body>
</html>