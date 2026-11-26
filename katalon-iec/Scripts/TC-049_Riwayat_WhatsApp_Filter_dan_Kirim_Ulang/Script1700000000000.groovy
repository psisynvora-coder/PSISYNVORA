import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'Admin@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/riwayat-whatsapp')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_RiwayatWA/heading_Riwayat_WA'))
WebUI.setText(findTestObject('Object Repository/Page_Admin_RiwayatWA/input_cari_wa'), '0812')
WebUI.selectOptionByValue(findTestObject('Object Repository/Page_Admin_RiwayatWA/select_jenis'), 'penempatan_kelas', false)
WebUI.click(findTestObject('Object Repository/Page_Admin_RiwayatWA/btn_terapkan'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
WebUI.click(findTestObject('Object Repository/Page_Admin_RiwayatWA/btn_reset'))
WebUI.waitForPageLoad(10)
WebUI.closeBrowser()
