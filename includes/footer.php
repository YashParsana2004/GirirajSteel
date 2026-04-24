    </main>
    <footer class="bg-slate-900 dark:bg-black w-full py-12 px-6 border-t border-slate-800 mt-16">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 max-w-7xl mx-auto">
            <div>
                <span class="text-lg font-bold text-white mb-4 block font-['Work_Sans']">GiriRaj Steel</span>
                <p class="text-slate-400 text-sm mb-6">Industrial leaders in stainless steel supply and distribution. Precision metal solutions for global engineering.</p>
                <div class="flex gap-4">
                    <span class="material-symbols-outlined text-slate-500 hover:text-white cursor-pointer transition-colors">public</span>
                    <span class="material-symbols-outlined text-slate-500 hover:text-white cursor-pointer transition-colors">alternate_email</span>
                    <span class="material-symbols-outlined text-slate-500 hover:text-white cursor-pointer transition-colors">call</span>
                </div>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-4 font-['Work_Sans']">Quick Links</h4>
                <ul class="space-y-2">
                    <li><a class="text-slate-400 hover:text-white transition-colors text-sm hover:underline decoration-slate-500 underline-offset-4" href="/GiriRajSteel/products.php">Inventory</a></li>
                    <li><a class="text-slate-400 hover:text-white transition-colors text-sm hover:underline decoration-slate-500 underline-offset-4" href="/GiriRajSteel/products.php">Product Catalog</a></li>
                    <li><a class="text-slate-400 hover:text-white transition-colors text-sm hover:underline decoration-slate-500 underline-offset-4" href="/GiriRajSteel/faqs.php">Technical Blueprints</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-4 font-['Work_Sans']">Support</h4>
                <ul class="space-y-2">
                    <li><a class="text-slate-400 hover:text-white transition-colors text-sm hover:underline decoration-slate-500 underline-offset-4" href="/GiriRajSteel/policies.php">Quality Assurance</a></li>
                    <li><a class="text-slate-400 hover:text-white transition-colors text-sm hover:underline decoration-slate-500 underline-offset-4" href="/GiriRajSteel/contact.php">Contact Support</a></li>
                    <li><a class="text-slate-400 hover:text-white transition-colors text-sm hover:underline decoration-slate-500 underline-offset-4" href="/GiriRajSteel/policies.php">Shipping Policy</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-4 font-['Work_Sans']">Office</h4>
                <p class="text-slate-400 text-sm">Industrial Hub, Steel Yard Area<br/>Mumbai, Maharashtra 400001<br/>India</p>
                <p class="text-slate-400 text-sm mt-4">+91 (22) 2345 6789</p>
            </div>
        </div>
        <div class="max-w-7xl mx-auto mt-12 pt-8 border-t border-slate-800 flex flex-col md:flex-row justify-between items-center gap-4">
            <p class="text-slate-500 text-sm antialiased font-['Work_Sans']">© <?= date('Y') ?> GiriRaj Steel. Strength and Precision in Every Beam.</p>
            <div class="flex gap-6 text-slate-500 text-xs">
                <a class="hover:text-white transition-colors" href="/GiriRajSteel/policies.php">Privacy Policy</a>
                <a class="hover:text-white transition-colors" href="/GiriRajSteel/policies.php">Terms of Service</a>
            </div>
        </div>
    </footer>
    <div class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-slate-200 z-50 flex justify-around py-3">
        <a class="flex flex-col items-center gap-1 text-slate-900" href="/GiriRajSteel/index.php">
            <span class="material-symbols-outlined">home</span>
            <span class="text-[10px] font-bold">Home</span>
        </a>
        <a class="flex flex-col items-center gap-1 text-slate-400" href="/GiriRajSteel/products.php">
            <span class="material-symbols-outlined">category</span>
            <span class="text-[10px]">Categories</span>
        </a>
        <a class="flex flex-col items-center gap-1 text-slate-400" href="/GiriRajSteel/products.php">
            <span class="material-symbols-outlined">inventory_2</span>
            <span class="text-[10px]">Stock</span>
        </a>
        <a class="flex flex-col items-center gap-1 text-slate-400" href="<?= current_user() ? '/GiriRajSteel/user/dashboard.php' : '/GiriRajSteel/Login.php' ?>">
            <span class="material-symbols-outlined">account_circle</span>
            <span class="text-[10px]">Profile</span>
        </a>
    </div>
</body>
</html>
