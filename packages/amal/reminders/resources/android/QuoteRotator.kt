package com.amal.plugins.reminders

import android.content.Context
import android.os.Handler
import android.os.Looper
import android.util.TypedValue
import android.view.Gravity
import android.view.View
import android.widget.LinearLayout
import android.widget.TextView

/**
 * Verses and hadiths taking turns on the alarm page: each fades and drifts
 * out, the next fades in. Without system animations it simply swaps.
 */
class QuoteRotator(
    context: Context,
    private val quotes: List<AlarmQuote>,
    fonts: AlarmFonts,
    private val alignStart: Boolean = false,
) : LinearLayout(context) {
    private val arabic = line(fonts.arabic, 22f, AlarmColors.GOLD_LIGHT, 1.55f).apply {
        textDirection = View.TEXT_DIRECTION_RTL
    }
    private val meaning = line(fonts.regular, 15f, AlarmColors.CREAM, 1.5f)
    private val source = line(fonts.medium, 13f, AlarmColors.GOLD_LIGHT, 1.2f)
    private val ticker = Handler(Looper.getMainLooper())
    private var index = if (quotes.isEmpty()) 0 else (quotes.indices).random()
    private val next = Runnable { advance() }

    init {
        orientation = VERTICAL
        gravity = Gravity.CENTER
        addView(arabic, spaced(0f))
        addView(meaning, spaced(10f))
        addView(source, spaced(8f))
        // Screen readers announce each new quote as it appears.
        accessibilityLiveRegion = View.ACCESSIBILITY_LIVE_REGION_POLITE
        if (quotes.isEmpty()) visibility = GONE
        show(index)
    }

    override fun onAttachedToWindow() {
        super.onAttachedToWindow()
        ticker.removeCallbacks(next)
        if (quotes.size > 1) ticker.postDelayed(next, SHOW_MS)
    }

    override fun onDetachedFromWindow() {
        ticker.removeCallbacks(next)
        super.onDetachedFromWindow()
    }

    private fun advance() {
        index = (index + 1) % quotes.size
        if (!motionAllowed()) {
            show(index)
        } else {
            val drift = dpf(10f)
            animate().alpha(0f).translationY(-drift).setDuration(FADE_MS).withEndAction {
                show(index)
                translationY = drift
                animate().alpha(1f).translationY(0f).setDuration(FADE_MS).start()
            }.start()
        }
        ticker.postDelayed(next, SHOW_MS)
    }

    private fun show(position: Int) {
        val quote = quotes.getOrNull(position) ?: return
        arabic.text = quote.arabic
        arabic.visibility = if (quote.arabic.isBlank()) GONE else VISIBLE
        meaning.text = quote.text
        source.text = quote.source
    }

    private fun line(face: android.graphics.Typeface, sizeSp: Float, color: Int, spacing: Float) = TextView(context).apply {
        typeface = face
        setTextColor(color)
        setTextSize(TypedValue.COMPLEX_UNIT_SP, sizeSp)
        setLineSpacing(0f, spacing)
        gravity = if (alignStart) Gravity.START else Gravity.CENTER_HORIZONTAL
    }

    private fun spaced(topDp: Float) = LayoutParams(LayoutParams.MATCH_PARENT, LayoutParams.WRAP_CONTENT).apply {
        topMargin = dpf(topDp).toInt()
    }

    companion object {
        private const val SHOW_MS = 9_000L
        private const val FADE_MS = 450L
    }
}
