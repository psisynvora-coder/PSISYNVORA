import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'Admin@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/pengaturan-qris')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_QRIS/heading_Pengaturan_QRIS'))
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Admin_QRIS/btn_nonaktifkan_qris'), 3, FailureHandling.OPTIONAL)) {
    WebUI.scrollToElement(findTestObject('Object Repository/Page_Admin_QRIS/btn_nonaktifkan_qris'), 5)
    WebUI.click(findTestObject('Object Repository/Page_Admin_QRIS/btn_nonaktifkan_qris'))
    WebUI.delay(2)
    WebUI.waitForPageLoad(10)
    WebUI.verifyTextPresent('QRIS resmi IEC berhasil dinonaktifkan.', false)
}
Helper.logout()

Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/pembayaran')
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Siswa_Pembayaran/radio_metode_qris'), 3, FailureHandling.OPTIONAL)) {
    WebUI.scrollToElement(findTestObject('Object Repository/Page_Siswa_Pembayaran/radio_metode_qris'), 5)
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Pembayaran/radio_metode_qris'))
    WebUI.delay(1)
    WebUI.verifyTextPresent('QRIS belum tersedia. Silakan hubungi Admin untuk informasi pembayaran.', false)
}
Helper.logout()

Helper.login('admin', 'admin01', 'Admin@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/pengaturan-qris')
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Admin_QRIS/btn_aktifkan_qris'), 3, FailureHandling.OPTIONAL)) {
    WebUI.scrollToElement(findTestObject('Object Repository/Page_Admin_QRIS/btn_aktifkan_qris'), 5)
    WebUI.click(findTestObject('Object Repository/Page_Admin_QRIS/btn_aktifkan_qris'))
    WebUI.delay(2)
    WebUI.waitForPageLoad(10)
}
WebUI.closeBrowser()
