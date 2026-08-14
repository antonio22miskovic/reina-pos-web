<template>
  <footer class="bg-reina-dark-900 text-reina-dark-300">
    <div class="container-page py-14 sm:py-20">
      <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-1">
          <NuxtLink to="/" class="inline-flex items-center gap-2 mb-4">
            <div class="h-9 w-9 rounded-xl bg-reina-gradient flex items-center justify-center">
              <span class="text-white font-display font-extrabold text-lg">R</span>
            </div>
            <span class="font-display font-extrabold text-lg text-white">Reina POS</span>
          </NuxtLink>
          <p class="text-sm leading-relaxed text-reina-dark-400 max-w-xs">
            El sistema de punto de venta que tu negocio necesita para escalar sin perder el control.
          </p>
        </div>

        <div>
          <h3 class="font-display font-bold text-white mb-4 text-sm uppercase tracking-wider">Producto</h3>
          <ul class="space-y-3 text-sm">
            <li><a href="#features" class="hover:text-white transition-colors">Funciones</a></li>
            <li><a href="#pricing" class="hover:text-white transition-colors">Precios</a></li>
            <li><a href="#faq" class="hover:text-white transition-colors">FAQ</a></li>
            <li><a href="/blog" class="hover:text-white transition-colors">Blog</a></li>
          </ul>
        </div>

        <div>
          <h3 class="font-display font-bold text-white mb-4 text-sm uppercase tracking-wider">Legal</h3>
          <ul class="space-y-3 text-sm">
            <li><NuxtLink to="/legal/terminos" class="hover:text-white transition-colors">Términos</NuxtLink></li>
            <li><NuxtLink to="/legal/privacidad" class="hover:text-white transition-colors">Privacidad</NuxtLink></li>
            <li><NuxtLink to="/legal/cookies" class="hover:text-white transition-colors">Cookies</NuxtLink></li>
            <li><NuxtLink to="/legal/reembolso" class="hover:text-white transition-colors">Reembolso</NuxtLink></li>
          </ul>
        </div>

        <div>
          <h3 class="font-display font-bold text-white mb-4 text-sm uppercase tracking-wider">Soporte</h3>
          <ul class="space-y-3 text-sm">
            <li>
              <a href="https://wa.me/584140000000" target="_blank" rel="noopener" class="hover:text-white transition-colors">
                WhatsApp
              </a>
            </li>
            <li>
              <a href="mailto:soporte@reina-pos.com" class="hover:text-white transition-colors">
                soporte@reina-pos.com
              </a>
            </li>
          </ul>
        </div>
      </div>

      <div class="mt-12 pt-8 border-t border-reina-dark-800 flex flex-col sm:flex-row justify-between items-center gap-4">
        <p class="text-xs text-reina-dark-400">
          © {{ new Date().getFullYear() }} Reina POS. Hecho con foco para comerciantes.
        </p>
        <p class="text-xs text-reina-dark-500">
          Licencia de por vida · Sin suscripciones
        </p>
      </div>
    </div>
  </footer>
</template>