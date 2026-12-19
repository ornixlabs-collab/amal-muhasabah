package com.amal.plugins.reminders

import android.app.Activity
import android.content.Intent
import android.graphics.drawable.GradientDrawable
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.util.TypedValue
import android.view.Gravity
import android.view.View
import android.view.ViewGroup
import android.view.WindowInsets
import android.view.WindowManager
import android.widget.FrameLayout
import android.widget.LinearLayout
import android.widget.ScrollView
import android.widget.TextView
import android.window.OnBackInvokedDispatcher
import org.json.JSONObject

/**
 * The Tahajjud alarm over the lock screen, in the look chosen in Settings:
 * mihrab (tap to stop), night sky (slide to stop) or pulse (hold to stop).
 * Verses and hadiths take turns in the middle. A preview (from Settings)
 * is silent and its buttons only close it.
 */
class AlarmActivity : Activity() {
    private var reminderId: String? = null
    private var preview = false
    private lateinit var content: AlarmContent
    private lateinit var fonts: AlarmFonts
    private var clockView: TextView? = null
    private val ticker = Handler(Looper.getMainLooper())
    private val tick = object : Runnable {
        override fun run() {
            clockView?.text = content.clock()
            // Next tick just after the minute turns.
            ticker.postDelayed(this, MINUTE_MS - System.currentTimeMillis() % MINUTE_MS + 50)
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        showOverLockScreen()
        onBackInvokedDispatcher.registerOnBackInvokedCallback(OnBackInvokedDispatcher.PRIORITY_DEFAULT) {
            // Back never silences the alarm unnoticed: it snoozes, so it rings again.
            act(ReminderNotifier.ACTION_SNOOZE)
        }

        fonts = AlarmFonts(this)
        render(intent)
    }

    private fun render(intent: Intent) {
        val loaded = load(intent) ?: run { finishAndRemoveTask(); return }
        content = loaded
        clockView = null
        val page = when (content.style) {
            AlarmContent.STYLE_NIGHT -> nightPage()
            AlarmContent.STYLE_PULSE -> pulsePage()
            else -> mihrabPage()
        }
        setContentView(page)
        ticker.removeCallbacks(tick)
        ticker.post(tick)
    }

    override fun onResume() {
        super.onResume()
        if (::content.isInitialized) {
            ticker.removeCallbacks(tick)
            ticker.post(tick)
        }
    }

    override fun onPause() {
        ticker.removeCallbacks(tick)
        super.onPause()
    }

    /**
     * Opened again while showing: the same alarm (the receiver and the
     * full-screen intent both open it) is ignored; another one replaces it.
     */
    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        val sameAlarm = !preview && intent.getStringExtra(ReminderScheduler.EXTRA_ID) == reminderId
        if (sameAlarm) return
        setIntent(intent)
        preview = false
        reminderId = null
        render(intent)
    }

    private fun load(intent: Intent): AlarmContent? {
        val previewItem = intent.getStringExtra(EXTRA_PREVIEW_ITEM)
        if (previewItem != null) {
            preview = true
            val labels = runCatching { JSONObject(intent.getStringExtra(EXTRA_PREVIEW_LABELS) ?: "{}") }.getOrDefault(JSONObject())
            val item = runCatching { JSONObject(previewItem) }.getOrNull() ?: return null
            return AlarmContent(labels, item)
        }

        reminderId = intent.getStringExtra(ReminderScheduler.EXTRA_ID)
        val item = reminderId?.let { ReminderStore.item(this, it) } ?: return null
        return AlarmContent.stored(this, item)
    }

    private fun act(action: String) {
        if (!preview) reminderId?.let { ReminderActionReceiver.handle(this, action, it) }
        // Its own task: closing returns to the lock screen, not into the app.
        finishAndRemoveTask()
    }

    private fun stop() = act(ReminderNotifier.ACTION_DISMISS)

    private fun snooze() = act(ReminderNotifier.ACTION_SNOOZE)

    // ---- A · Mihrab: the clock inside an arch, one big button. ----

    private fun mihrabPage(): View {
        val column = column(AlarmColors.EMERALD, Gravity.CENTER_HORIZONTAL)

        val archHeight = minOf(dp(360), (resources.displayMetrics.heightPixels * 0.40f).toInt())
        val arch = FrameLayout(this)
        arch.addView(ArchView(this), FrameLayout.LayoutParams(MATCH, MATCH))
        val inside = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            gravity = Gravity.CENTER_HORIZONTAL
            setPadding(dp(36), (archHeight * 0.17f).toInt(), dp(36), dp(12))
        }
        inside.addView(StarView(this), LinearLayout.LayoutParams(dp(30), dp(30)).apply {
            gravity = Gravity.CENTER_HORIZONTAL
            bottomMargin = dp(12)
        })
        inside.addView(text(content.heading, 16f, AlarmColors.GOLD_LIGHT, fonts.semiBold))
        inside.addView(clock(80f))
        inside.addView(text(content.detail, 14f, AlarmColors.MUTED, fonts.regular).apply { setPadding(0, dp(6), 0, 0) })
        arch.addView(inside, FrameLayout.LayoutParams(MATCH, WRAP))
        column.addView(arch, LinearLayout.LayoutParams(dp(300), archHeight).apply { gravity = Gravity.CENTER_HORIZONTAL })

        column.addView(quotes(), fill())
        column.addView(pill(content.text("stop", "Stop"), filled = true, height = 60) { stop() }, wide())
        column.addView(pill(content.text("snooze", "Snooze"), filled = false, height = 52) { snooze() }, wide(top = 12))
        return column
    }

    // ---- B · Night sky: stars and crescent, slide to stop. ----

    private fun nightPage(): View {
        val frame = FrameLayout(this)
        frame.addView(NightSkyView(this), FrameLayout.LayoutParams(MATCH, MATCH))

        val column = column(null, Gravity.START)
        column.addView(text(content.heading, 15f, AlarmColors.GOLD_LIGHT, fonts.semiBold, Gravity.START))
        column.addView(clock(92f, Gravity.START))
        column.addView(text(content.detail, 15f, AlarmColors.MUTED, fonts.regular, Gravity.START).apply { setPadding(0, dp(8), dp(64), 0) })
        if (content.note.isNotBlank()) {
            column.addView(text(content.note, 14f, AlarmColors.MUTED, fonts.regular, Gravity.START))
        }

        val card = FrameLayout(this).apply {
            background = GradientDrawable().apply {
                cornerRadius = dp(20).toFloat()
                setColor(0x8C0D4A3A.toInt())
                setStroke(dp(1), 0x8CB8913A.toInt())
            }
            setPadding(dp(20), dp(18), dp(20), dp(18))
            addView(quotes(alignStart = true), FrameLayout.LayoutParams(MATCH, MATCH))
        }
        column.addView(card, fill())

        column.addView(SlideToStopView(this, content.text("slide", "Slide to stop"), fonts.semiBold) { stop() }, wide(height = 68))
        column.addView(link(content.text("snooze", "Snooze")) { snooze() }, LinearLayout.LayoutParams(WRAP, dp(48)).apply {
            gravity = Gravity.CENTER_HORIZONTAL
            topMargin = dp(12)
        })
        frame.addView(column, FrameLayout.LayoutParams(MATCH, MATCH))
        return frame
    }

    // ---- C · Pulse: rings around a button that is held to stop. ----

    private fun pulsePage(): View {
        val column = column(AlarmColors.EMERALD, Gravity.CENTER_HORIZONTAL)
        column.addView(text(content.heading, 15f, AlarmColors.GOLD_LIGHT, fonts.semiBold))
        column.addView(clock(68f))
        column.addView(text(content.detail, 14f, AlarmColors.MUTED, fonts.regular))

        val hold = HoldToStopView(
            this,
            content.text("hold", "Stop"),
            content.text("hold_hint", "Press and hold"),
            fonts.bold,
            fonts.medium,
        ) { stop() }
        column.addView(hold, LinearLayout.LayoutParams(dp(250), dp(250)).apply {
            gravity = Gravity.CENTER_HORIZONTAL
            topMargin = dp(28)
        })
        column.addView(quotes(), fill())
        column.addView(pill(content.text("snooze", "Snooze"), filled = false, height = 52) { snooze() }, wide())
        return column
    }

    // ---- Shared pieces ----

    /** Full-screen column that keeps clear of the status and navigation bars. */
    private fun column(background: Int?, align: Int) = LinearLayout(this).apply {
        orientation = LinearLayout.VERTICAL
        gravity = align
        background?.let { setBackgroundColor(it) }
        setPadding(dp(28), dp(32), dp(28), dp(36))
        setOnApplyWindowInsetsListener { view, insets ->
            val bars = insets.getInsets(WindowInsets.Type.systemBars() or WindowInsets.Type.displayCutout())
            view.setPadding(bars.left + dp(28), bars.top + dp(24), bars.right + dp(28), bars.bottom + dp(28))
            insets
        }
    }

    /** Centred in the space left; scrolls instead of clipping a long hadith on a short screen. */
    private fun quotes(alignStart: Boolean = false): View = ScrollView(this).apply {
        isFillViewport = true
        isVerticalScrollBarEnabled = false
        val holder = FrameLayout(this@AlarmActivity)
        holder.addView(QuoteRotator(this@AlarmActivity, content.quotes, fonts, alignStart), FrameLayout.LayoutParams(MATCH, WRAP, Gravity.CENTER_VERTICAL))
        addView(holder, FrameLayout.LayoutParams(MATCH, WRAP))
    }

    private fun clock(sizeSp: Float, align: Int = Gravity.CENTER_HORIZONTAL) =
        text(content.clock(), sizeSp, AlarmColors.CREAM, fonts.bold, align).also {
            it.includeFontPadding = false
            clockView = it
        }

    private fun text(value: String, sizeSp: Float, color: Int, face: android.graphics.Typeface, align: Int = Gravity.CENTER_HORIZONTAL) =
        TextView(this).apply {
            text = value
            typeface = face
            gravity = align
            setTextColor(color)
            setTextSize(TypedValue.COMPLEX_UNIT_SP, sizeSp)
            visibility = if (value.isBlank()) View.GONE else View.VISIBLE
            layoutParams = LinearLayout.LayoutParams(MATCH, WRAP)
        }

    private fun pill(label: String, filled: Boolean, height: Int, onTap: () -> Unit) = TextView(this).apply {
        text = label
        typeface = if (filled) fonts.bold else fonts.semiBold
        gravity = Gravity.CENTER
        setTextSize(TypedValue.COMPLEX_UNIT_SP, if (filled) 18f else 16f)
        setTextColor(if (filled) AlarmColors.EMERALD else AlarmColors.GOLD_LIGHT)
        minHeight = dp(height)
        background = GradientDrawable().apply {
            cornerRadius = dp(height / 2).toFloat()
            setColor(if (filled) AlarmColors.GOLD_LIGHT else 0)
            if (!filled) setStroke(dp(1.5f), AlarmColors.GOLD)
        }
        isClickable = true
        isFocusable = true
        setOnClickListener { onTap() }
    }

    private fun link(label: String, onTap: () -> Unit) = TextView(this).apply {
        text = label
        typeface = fonts.medium
        gravity = Gravity.CENTER
        setTextSize(TypedValue.COMPLEX_UNIT_SP, 16f)
        setTextColor(AlarmColors.MUTED)
        paintFlags = paintFlags or android.graphics.Paint.UNDERLINE_TEXT_FLAG
        setPadding(dp(24), 0, dp(24), 0)
        isClickable = true
        isFocusable = true
        setOnClickListener { onTap() }
    }

    /** Takes the space left between the top block and the buttons. */
    private fun fill() = LinearLayout.LayoutParams(MATCH, 0, 1f).apply {
        topMargin = dp(16)
        bottomMargin = dp(16)
    }

    private fun wide(top: Int = 0, height: Int = 0) =
        LinearLayout.LayoutParams(MATCH, if (height > 0) dp(height) else WRAP).apply { topMargin = dp(top) }

    private fun showOverLockScreen() {
        setShowWhenLocked(true)
        setTurnScreenOn(true)
        window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)
    }

    private fun dp(value: Int): Int = (value * resources.displayMetrics.density).toInt()

    private fun dp(value: Float): Int = (value * resources.displayMetrics.density).toInt()

    companion object {
        const val EXTRA_PREVIEW_ITEM = "amal_alarm_preview_item"
        const val EXTRA_PREVIEW_LABELS = "amal_alarm_preview_labels"
        private const val MINUTE_MS = 60_000L
        private const val MATCH = ViewGroup.LayoutParams.MATCH_PARENT
        private const val WRAP = ViewGroup.LayoutParams.WRAP_CONTENT
    }
}
