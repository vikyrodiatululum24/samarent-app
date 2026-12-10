<!-- Wizard Progress Steps -->
<div class="bg-white rounded-lg shadow-md p-4 sm:p-6 mb-4 sm:mb-6">
    <div class="flex items-start justify-between">
        <!-- Step 1 Indicator -->
        <div class="flex-1 text-center cursor-pointer" @click="goToStep(1)">
            <div class="w-9 h-9 sm:w-10 sm:h-10 mx-auto rounded-full flex items-center justify-center font-bold transition-colors duration-200"
                 :class="step === 1 ? 'bg-blue-600 text-white' : (step > 1 ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-600')">
                <template x-if="step > 1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </template>
                <template x-if="step <= 1">
                    <span class="text-sm sm:text-base">1</span>
                </template>
            </div>
            <p class="text-[11px] sm:text-sm font-semibold mt-2 leading-tight" :class="step === 1 ? 'text-blue-600' : 'text-gray-500'">Informasi BASTK</p>
        </div>

        <div class="w-1/6 border-t-2 mt-4 sm:mt-5" :class="step > 1 ? 'border-green-500' : 'border-gray-200'"></div>

        <!-- Step 2 Indicator -->
        <div class="flex-1 text-center cursor-pointer" @click="goToStep(2)">
            <div class="w-9 h-9 sm:w-10 sm:h-10 mx-auto rounded-full flex items-center justify-center font-bold transition-colors duration-200"
                 :class="step === 2 ? 'bg-blue-600 text-white' : (step > 2 ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-600')">
                <template x-if="step > 2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </template>
                <template x-if="step <= 2">
                    <span class="text-sm sm:text-base">2</span>
                </template>
            </div>
            <p class="text-[11px] sm:text-sm font-semibold mt-2 leading-tight" :class="step === 2 ? 'text-blue-600' : 'text-gray-500'">Kelengkapan &amp; Kondisi</p>
        </div>

        <div class="w-1/6 border-t-2 mt-4 sm:mt-5" :class="step > 2 ? 'border-green-500' : 'border-gray-200'"></div>

        <!-- Step 3 Indicator -->
        <div class="flex-1 text-center cursor-pointer" @click="goToStep(3)">
            <div class="w-9 h-9 sm:w-10 sm:h-10 mx-auto rounded-full flex items-center justify-center font-bold transition-colors duration-200"
                 :class="step === 3 ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-600'">
                <span class="text-sm sm:text-base">3</span>
            </div>
            <p class="text-[11px] sm:text-sm font-semibold mt-2 leading-tight" :class="step === 3 ? 'text-blue-600' : 'text-gray-500'">Dokumentasi Foto</p>
        </div>
    </div>
</div>
